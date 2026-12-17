#!/bin/bash
BASE=http://localhost:8000/api/v1
mkdir -p /tmp/papershop_v1_tests
curl -s "$BASE/commandes" > /tmp/papershop_v1_tests/v1_liste.json
curl -s "$BASE/commandes/1" > /tmp/papershop_v1_tests/v1_une.json
curl -s -o /tmp/papershop_v1_tests/v1_404.json -w "%{http_code}" "$BASE/commandes/999999" > /tmp/papershop_v1_tests/v1_404.status
curl -s -X POST "$BASE/commandes" -H "Content-Type: application/json" -d '{"client":""}' > /tmp/papershop_v1_tests/v1_validation.json
echo "---saved to /tmp/papershop_v1_tests---"