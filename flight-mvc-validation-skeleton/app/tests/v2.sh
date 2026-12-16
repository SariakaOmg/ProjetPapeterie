#!/bin/bash
set -euo pipefail
BASE=${BASE:-http://localhost:8000/api/v2}

echo "== LISTE (pagination + filtre) =="
curl -si "$BASE/commandes?page=1&limite=5&statut=en_attente" | tee /tmp/v2_liste.txt

echo "\n== UNE =="
curl -si "$BASE/commandes/1" | tee /tmp/v2_une.txt

echo "\n== 404 =="
curl -si "$BASE/commandes/99999" | tee /tmp/v2_404.txt

echo "\n== CREATION =="
curl -si -X POST "$BASE/commandes" \
  -H "Content-Type: application/json" \
  -d '{"client":"Rakoto","montant":15000,"statut":"en_attente","date_cmd":"2026-12-15"}' | tee /tmp/v2_post.txt

echo "\n== VALIDATION 400 =="
curl -si -X POST "$BASE/commandes" \
  -H "Content-Type: application/json" \
  -d '{"client":"","montant":-5}' | tee /tmp/v2_bad.txt

echo "\n== MODIFICATION =="
curl -si -X PUT "$BASE/commandes/1" \
  -H "Content-Type: application/json" \
  -d '{"client":"Rakoto","montant":18000,"statut":"livrée","date_cmd":"2026-12-15"}' | tee /tmp/v2_put.txt
