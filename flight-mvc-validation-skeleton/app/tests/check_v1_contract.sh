#!/bin/bash
# Test automatisé (script) : échoue si un champ de la v1 change.
set -euo pipefail
BASE=${BASE:-http://localhost:8000/api/v1}
TMP=$(mktemp)
trap 'rm -f "$TMP"' EXIT

fail() { echo "ECHEC: $1" >&2; exit 1; }

echo "== vérification contrat v1 =="
curl -sf "$BASE/commandes" > "$TMP"

php -r '
$j = json_decode(file_get_contents($argv[1]), true);
if (!is_array($j)) { fwrite(STDERR, "réponse non JSON tableau\n"); exit(1); }
if (array_is_list($j) === false) { fwrite(STDERR, "la racine doit être un tableau\n"); exit(1); }
$expected = ["id","client","montant","statut","date_cmd"];
if (count($j) === 0) { echo "table vide: structure racine OK (tableau)\n"; exit(0); }
$keys = array_keys($j[0]);
sort($keys); sort($expected);
if ($keys !== $expected) { fwrite(STDERR, "champs v1 inattendus: ".implode(",",$keys)."\n"); exit(1); }
if (!is_int($j[0]["id"]) && !ctype_digit((string)$j[0]["id"])) { fwrite(STDERR, "id invalide\n"); exit(1); }
if (is_array($j[0]["montant"])) { fwrite(STDERR, "montant ne doit pas être un objet en v1\n"); exit(1); }
echo "contrat v1 OK\n";
' "$TMP" || fail "le contrat v1 a changé"
