import http from 'k6/http';
import { check } from 'k6';

export const options = { vus: 5, duration: '20s' };
const BASE = __ENV.BASE || 'http://host.docker.internal:8000';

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
