# Kubernetes Example App (TODO API)

## Setup

Change "server" value of ip address in config to server ip address and paste to windows.

```bash
minikube kubectl -- config view --flatten > /tmp/kubeconfig-embedded
```

```bash
minikube start --driver=docker \
  --apiserver-ips=192.168.0.100 \
  --extra-config=apiserver.bind-address=0.0.0.0 \
  --listen-address=0.0.0.0 \
  --ports=8443:8443

minikube tunnel --bind-address=0.0.0.0
```

## Debugging

```bash
docker ps --filter name=minikube

kubectl patch pvc <pvc_name> -p '{"metadata":{"finalizers":null}}'
kubectl delete pvc <pvc_name> --grace-period=0 --force 
kubectl patch pv <pv_name> -p '{"metadata":{"finalizers":null}}'
kubectl delete pv <pv_name> --grace-period=0 --force 
```

## App Usage

After making changes in PHP code run this command to see changes.

Publish docker image to make changes available on k8s.

```bash
docker login
# don't need to build separately if built with docker compose
docker build -t todo-php-api:local .
docker tag todo-php-api:local greenleafwind/todo-php-api:2
docker push greenleafwind/todo-php-api:2
```

```bash
docker compose up -d --build
```

Apply manifests

```bash
kubectl apply -f k8s/
```

Change `localhost:8080` to `192.168.0.100` in url when sending request to k8s.

### Run migrations  
http://localhost:8080/migrate?v=1

### From project root
docker compose up --build -d

### Create
curl -s -X POST http://localhost:8080 \
  -H "Content-Type: application/json" \
  -d '{"text":"Learn Kubernetes","datetime":"2025-08-18 12:00:00"}'

### List all
curl -s http://localhost:8080

### Read one (replace ID)
curl -s "http://localhost:8080?id=1"

### Update (replace ID)
curl -s -X PUT "http://localhost:8080?id=1" \
  -H "Content-Type: application/json" \
  -d '{"text":"Practice Minikube","datetime":"2025-08-18 13:30:00"}'

### Delete (replace ID)
curl -s -X DELETE "http://localhost:8080?id=1"
