#!/bin/bash
BASE=http://localhost:8000/api/v2
mkdir -p /tmp/papershop_v2_tests
echo "GET /api/v2/commandes?page=1&limite=5"
curl -s "$BASE/commandes?page=1&limite=5" > /tmp/papershop_v2_tests/v2_liste.json
echo "---"
echo "GET /api/v2/commandes/1"
curl -s "$BASE/commandes/1" > /tmp/papershop_v2_tests/v2_une.json
echo "---"
echo "POST /api/v2/commandes (validation error example)"
curl -s -X POST "$BASE/commandes" -H "Content-Type: application/json" -d '{"client_id":"","point_vente_id":1}' > /tmp/papershop_v2_tests/v2_validation.json
echo "---saved to /tmp/papershop_v2_tests---"
