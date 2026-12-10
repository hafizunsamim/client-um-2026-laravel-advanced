import http from 'k6/http';
import { check } from 'k6';

// Stress: grow from 0 to PEAK people on the admin dashboard, hold, then drop.
// Watch where requests per second stop rising while response time keeps climbing: that is this machine's limit.
const peak = Number(__ENV.PEAK || 100);
export const options = {
  stages: [{ duration: '30s', target: peak / 4 }, { duration: '30s', target: peak / 2 }, { duration: '30s', target: peak }, { duration: '30s', target: peak }, { duration: '15s', target: 0 }],
};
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
