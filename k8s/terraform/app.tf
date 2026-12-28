# Your PVCs set no storageClassName, so the cluster needs a default one
resource "kubernetes_storage_class_v1" "gp3" {
  metadata {
    name        = "gp3"
    annotations = { "storageclass.kubernetes.io/is-default-class" = "true" }
  }
  storage_provisioner = "ebs.csi.aws.com"
  volume_binding_mode = "WaitForFirstConsumer"
  reclaim_policy      = "Delete"
  parameters          = { type = "gp3" }

  depends_on = [module.eks, module.vpc]
}

resource "random_password" "db" {
  length  = 24
  special = false
}

resource "random_bytes" "app_key" {
  length = 32
}

resource "kubernetes_secret_v1" "laravel" {
  metadata {
    name = "laravel-env-secret"
  }
  data = {
    APP_KEY     = "base64:${random_bytes.app_key.base64}"
    DB_PASSWORD = random_password.db.result
  }

  depends_on = [module.eks, module.vpc]
}

resource "helm_release" "app" {
  name    = "eks-100k"
  chart   = var.chart_path
  wait    = true # also makes MySQL ready before the post-install migration
  timeout = 900

  depends_on = [
    module.eks,
    module.vpc,
    aws_iam_role_policy_attachment.ebs_csi,
    kubernetes_storage_class_v1.gp3,
    kubernetes_secret_v1.laravel,
  ]
}

# Public Network Load Balancer in front of your Laravel pods
resource "kubernetes_service_v1" "public" {
  metadata {
    name        = "laravel-public"
    annotations = { "service.beta.kubernetes.io/aws-load-balancer-type" = "nlb" }
  }
  spec {
    type     = "LoadBalancer"
    selector = { app = "laravel" }
    port {
      port        = 80
      target_port = 8000
    }
  }

  depends_on = [helm_release.app]
}
