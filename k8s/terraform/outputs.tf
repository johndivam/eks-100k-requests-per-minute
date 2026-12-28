output "kubeconfig_command" {
  value = "aws eks update-kubeconfig --name ${module.eks.cluster_name} --region eu-north-1 --profile terraform_developper"
}

output "app_url" {
  value = "http://${kubernetes_service_v1.public.status[0].load_balancer[0].ingress[0].hostname}"
}

output "grafana_password" {
  value     = random_password.grafana.result
  sensitive = true
}
