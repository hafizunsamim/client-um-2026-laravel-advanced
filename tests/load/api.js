import http from 'k6/http';
import { check } from 'k6';

// A mobile app or another system reading the API with a token: facilities and the booking list.
export const options = { vus: 20, duration: '60s', thresholds: { http_req_failed: ['rate<0.01'] } };
const BASE = __ENV.BASE || 'http://localhost:8000';

export function setup() {
  const res = http.post(`${BASE}/api/v1/tokens`, JSON.stringify({ email: 'staff@computing.example.test', password: 'password', device_name: 'k6' }),
    { headers: { 'Content-Type': 'application/json', Accept: 'application/json' } });
  return { headers: { Authorization: `Bearer ${res.json('token')}`, Accept: 'application/json' } };
}

export default function ({ headers }) {
  const f = http.get(`${BASE}/api/v1/facilities`, { headers, tags: { page: 'api facilities' } });
  check(f, { 'facilities listed': (r) => r.status === 200 && Array.isArray(r.json('data')) });
  const b = http.get(`${BASE}/api/v1/bookings`, { headers, tags: { page: 'api bookings' } });
  check(b, { 'bookings listed': (r) => r.status === 200 });
}
