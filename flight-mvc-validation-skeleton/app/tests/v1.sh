#!/bin/bash
set -euo pipefail
BASE=${BASE:-http://localhost:8000/api/v1}

echo "== LISTE =="
curl -si "$BASE/commandes" | tee /tmp/v1_liste.txt

echo "\n== UNE (existante) =="
curl -si "$BASE/commandes/1" | tee /tmp/v1_une.txt

echo "\n== 404 =="
curl -si "$BASE/commandes/99999" | tee /tmp/v1_404.txt

echo "\n== CREATION =="
curl -si -X POST "$BASE/commandes" \
  -H "Content-Type: application/json" \
  -d '{"client":"Rakoto","montant":15000,"statut":"en_attente","date_cmd":"2026-12-15"}' | tee /tmp/v1_post.txt

echo "\n== VALIDATION 400 =="
curl -si -X POST "$BASE/commandes" \
  -H "Content-Type: application/json" \
  -d '{"client":"","montant":-5}' | tee /tmp/v1_bad.txt

echo "\n== SUPPRESSION =="
curl -si -X DELETE "$BASE/commandes/1" | tee /tmp/v1_delete.txt
