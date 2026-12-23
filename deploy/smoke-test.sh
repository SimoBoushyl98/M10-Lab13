#!/usr/bin/env bash
# Tests de fumée après déploiement (LAB 13, étape 20) : la sonde de santé et la liste des produits doivent répondre.
# Usage : smoke-test.sh <url_de_base> <chemin_de_sante>   ex. smoke-test.sh http://localhost:8000 /actuator/health
set -euo pipefail

BASE_URL="$1"
HEALTH_PATH="$2"

# curl -f échoue sur tout code HTTP >= 400 : le job (et donc le déploiement) est marqué en échec
echo "→ GET $HEALTH_PATH"
health_file="$(mktemp)"
code="$(curl -fsS --retry 5 --retry-delay 3 --retry-all-errors -o "$health_file" -w '%{http_code}' "$BASE_URL$HEALTH_PATH")"
# Spring et Express répondent en JSON ; le /up de Laravel renvoie une page HTML « Application up »
if grep -q 'Application up' "$health_file"; then
  echo "HTTP $code – Application up"
else
  echo "HTTP $code – $(head -c 200 "$health_file")"
fi

# Le contrat commun des trois API : GET /api/products renvoie un tableau JSON (peut être paginé côté Laravel)
echo "→ GET /api/products"
body="$(curl -fsS -H 'Accept: application/json' "$BASE_URL/api/products")"
echo "$body" | head -c 300
echo
echo "$body" | python3 -c 'import json,sys; d=json.load(sys.stdin); items=d["data"] if isinstance(d,dict) else d; print(f"{len(items)} produit(s) renvoyé(s)")'

echo "API is healthy"
