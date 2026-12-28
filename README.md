# Laravel on Kubernetes and AWS EKS: targeting 100,000 requests per minute

A Laravel 13 application running with Octane (FrankenPHP) on Kubernetes, deployed to AWS EKS with Terraform and Helm, monitored with Prometheus and Grafana and load tested with k6.

**Target:** 100,000 requests per minute (about 1,670 per second). This target has not been measured yet.

## Architecture

```mermaid
flowchart LR
  k6[k6 pod] --> svc[Service laravel :8080]
  svc --> app[Laravel Octane]
  app --> redis[(Redis: cache, sessions, queue)]
  redis --> worker[Queue worker]
  worker --> mysql[(MySQL 8.4)]
  app --> mysql
  prom[Prometheus] -. scrapes .-> app
  graf[Grafana] --> prom
```

Prometheus currently collects pod and node metrics, not application metrics.

## Stack

| Area | Tools |
|---|---|
| Application | Laravel 13, Octane, FrankenPHP, PHP 8.4 |
| Data | MySQL 8.4, Redis 7 |
| Containers | Docker, GHCR, Kubernetes, Helm |
| Infrastructure | Terraform, AWS VPC, EKS, EBS (gp3) |
| Monitoring | kube-prometheus-stack (Prometheus, Grafana, Alertmanager) |
| Load testing | k6 |

## Project layout

```
.
├── Dockerfile
├── k6_load.js
└── k8s/                # Helm chart
    ├── .helmignore     # must exclude terraform/
    ├── Chart.yaml
    ├── values.yaml
    ├── templates/
    └── terraform/
```

## What the chart includes

- Laravel deployment with startup, readiness and liveness probes on `/up`
- Separate queue worker
- Migration Job run as a Helm hook
- MySQL and Redis with persistent volumes
- CPU and memory requests and limits for Laravel, Redis and the worker

## Run on a local Kubernetes cluster

```powershell
php artisan key:generate --show
kubectl create secret generic laravel-env-secret --from-literal=APP_KEY="<your-app-key>" --from-literal=DB_PASSWORD="<your-db-password>"
helm lint k8s
helm upgrade --install eks-100k k8s
kubectl get pods
kubectl port-forward svc/laravel 8080:8080
```

Open http://localhost:8080.

## Deploy to AWS EKS

**Requirements:** Terraform, AWS CLI, kubectl, Helm, an AWS profile named `terraform_developper` with the needed IAM permissions, and a public image on GHCR.

Terraform creates the `laravel-env-secret` itself, so don't create it by hand.

In `laravel-config.yaml`, set `APP_ENV: production` and `APP_DEBUG: "false"`.

```powershell
cd k8s/terraform
terraform init
terraform apply -target="module.vpc" -target="module.eks" -target="aws_iam_role_policy_attachment.ebs_csi"
terraform apply
terraform output kubeconfig_command   # run the command it prints
kubectl get pods
kubectl get pvc
kubectl port-forward svc/laravel 8080:8080
```

The `-target` step is only needed to create the cluster the first time.

To deploy a specific image tag (run from the repository root):

```powershell
$sha = git rev-parse origin/main
helm upgrade eks-100k k8s --reuse-values --set image.tag=$sha
```

## Monitoring

```powershell
kubectl get pods -n monitoring
terraform output -raw grafana_password   # run from k8s/terraform, user: admin
kubectl -n monitoring port-forward svc/monitoring-grafana 3000:80
```

Open http://localhost:3000, then **Dashboards → Kubernetes / Compute Resources / Namespace (Pods)**.

## Load testing

The test runs inside the cluster and sends a constant request rate for 5 minutes. From the repository root:

```powershell
kubectl delete pod k6 --ignore-not-found
Get-Content k6_load.js | kubectl run k6 --rm -i --restart=Never --image=grafana/k6 -- run -e BASE_URL=http://laravel:8080 -e RATE=200 -
```

`RATE` is in requests per **second**. k6 shares the nodes with the application, which affects the results. The script tests `GET /` only.

### Results

| Rate (req/s) | Pods | p95 | p99 | Errors | Pod CPU |
|---|---|---|---|---|---|
| 200 | | | | | |
| 400 | | | | | |
| 800 | | | | | |
| 1,670 | | | | | |

To show p99, add `summaryTrendStats: ['avg', 'p(95)', 'p(99)', 'max']` to the k6 `options`.

## Screenshots

### Grafana dashboard
![Grafana dashboard showing pod CPU and memory](docs/screenshots/grafana.png)

### k6 load test
![k6 load test results](docs/screenshots/k6-results.png)

### Kubernetes pods
![Running pods in the EKS cluster](docs/screenshots/pods.png)

## Problems solved

| Problem | Solution |
|---|---|
| `Invalid count argument` from the EKS module | Removed `depends_on` from the module block |
| Node group failed: instance type not Free Tier eligible | Switched to an eligible instance type |
| AWS account cannot create load balancers | Use port-forward and in-cluster k6 for now |
| Provider `Unexpected Identity Change` after a timeout | Removed the service from Terraform state |
| k6 `connection refused` on `localhost` | Used the service name `laravel:8080` |

## Troubleshooting

```powershell
kubectl describe job eks-100k-migrate   # the job is deleted after it succeeds
kubectl logs deploy/laravel-worker --tail=50
kubectl exec deploy/laravel -c laravel -- php artisan migrate:status
```

## Limitations

- No public URL: the AWS account currently blocks load balancers
- MySQL and Redis are single pods
- Secrets are stored in the Terraform state, which must never be committed

## Roadmap

- [ ] Horizontal Pod Autoscaler at 70% CPU
- [ ] Node autoscaling
- [ ] Logs and traces with Loki, Tempo and OpenTelemetry
- [ ] MySQL and Redis exporters
- [ ] Public load balancer with HTTPS
- [ ] Amazon RDS for MySQL

## Cleanup

The cluster costs money while it runs. From `k8s/terraform`:

```powershell
terraform destroy
```

This also deletes the database data.