#!/usr/bin/env bash
# Implanta uma versão da API PetCare usando a imagem publicada no GHCR.
#   Atualizar:  ./deploy.sh 1.1.0
#   Rollback:   ./deploy.sh 1.0.0   (é o mesmo comando, com a versão anterior)
set -euo pipefail   # para no primeiro erro

VERSAO="${1:?Informe a versão. Exemplo: ./deploy.sh 1.0.0}"
export APP_VERSION="$VERSAO"
COMPOSE="docker compose -f docker-compose.prod.yml"

echo ">> 1/3 Baixando a imagem ghcr.io/jaelsoo/petcare-api:$VERSAO"
$COMPOSE pull api

echo ">> 2/3 Implantando a versão $VERSAO (espera a API ficar saudável)"
$COMPOSE up -d --wait

echo ">> 3/3 Conferindo o /health"
curl -s http://localhost:8090/health
echo

# Histórico das implantações (data e versão)
echo "$(date '+%Y-%m-%d %H:%M:%S') implantada a versão $VERSAO" >> deploys.log