import http from 'k6/http';
import { check } from 'k6';

// 10 people for 60 seconds: enough to queue for the 5 workers, not enough to fill a laptop's CPU.
export const options = { vus: 10, duration: '60s' };
// localhost works for k6 installed on the laptop and for k6 in Docker on the app container's network.
const BASE = __ENV.BASE || 'http://localhost:8000';

export function setup() {
  const page = http.get(`${BASE}/login`);
  const _token = page.html().find('input[name=_token]').first().attr('value');
  http.post(`${BASE}/login`, { _token, email: 'admin@computing.example.test', password: 'password' });
  return http.cookieJar().cookiesForURL(BASE);
}

export default function (cookies) {
  for (const name in cookies) http.cookieJar().set(BASE, name, cookies[name][0]);
  const res = http.get(`${BASE}/admin/dashboard`);
  check(res, { 'dashboard answered': (r) => r.status === 200 && r.body.includes('Bookings this week') });
}
