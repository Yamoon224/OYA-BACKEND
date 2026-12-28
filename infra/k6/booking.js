// Load test of the public journey (specification section 11).
//   k6 run -e API=https://api.example.com/api/v1 infra/k6/booking.js
// Run it against a staging environment only, never against production data.
import { check, sleep } from 'k6';
import http from 'k6/http';

const API = __ENV.API || 'http://localhost:8000/api/v1';

export const options = {
  stages: [
    { duration: '1m', target: 100 },
    { duration: '3m', target: 100 },
    { duration: '30s', target: 0 },
  ],
  thresholds: {
    http_req_failed: ['rate<0.01'],
    'http_req_duration{kind:read}': ['p(95)<500'],
  },
};

export default function () {
  const read = { headers: { Accept: 'application/json' }, tags: { kind: 'read' } };
  const list = http.get(`${API}/resources`, read);
  check(list, { 'catalogue answers': (r) => r.status === 200 });

  const resources = list.status === 200 ? list.json('data') : [];
  if (resources.length > 0) {
    const day = new Date(Date.now() + 2 * 86400000).toISOString().slice(0, 10);
    const slots = http.get(`${API}/resources/${resources[0].id}/availability?from=${day}&to=${day}`, read);
    check(slots, { 'availability answers': (r) => r.status === 200 });
  }
  sleep(1);
}
