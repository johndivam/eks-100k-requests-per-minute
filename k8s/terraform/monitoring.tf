resource "random_password" "grafana" {
  length  = 20
  special = false
}

# Prometheus, Grafana, Alertmanager, node-exporter and kube-state-metrics
resource "helm_release" "monitoring" {
  name             = "monitoring"
  repository       = "https://prometheus-community.github.io/helm-charts"
  chart            = "kube-prometheus-stack"
  namespace        = "monitoring"
  create_namespace = true
  timeout          = 900

  set_sensitive = [{
    name  = "grafana.adminPassword"
    value = random_password.grafana.result
  }]

  depends_on = [module.eks, module.vpc]
}
