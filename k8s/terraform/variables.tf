variable "cluster_name" {
  type    = string
  default = "eks-100k"
}

variable "chart_path" {
  description = "Folder that contains Chart.yaml"
  type        = string
  default     = ".."
}
