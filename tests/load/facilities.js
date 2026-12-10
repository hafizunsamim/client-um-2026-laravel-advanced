import http from 'k6/http';
import { check, sleep } from 'k6';

// A student looks for a room: the week's availability, then one facility. Read-heavy, the most common visit.
export const options = { vus: 20, duration: '60s', thresholds: { http_req_failed: ['rate<0.01'] } };
const BASE = __ENV.BASE || 'http://localhost:8000';

export function setup() {
  const page = http.get(`${BASE}/login`);
  const _token = page.html().find('input[name=_token]').first().attr('value');
  http.post(`${BASE}/login`, { _token, email: 'student@computing.example.test', password: 'password' });
  return http.cookieJar().cookiesForURL(BASE);
}

export default function (cookies) {
  for (const name in cookies) http.cookieJar().set(BASE, name, cookies[name][0]);
  const list = http.get(`${BASE}/facilities`, { tags: { page: 'facilities' } });
  check(list, { 'availability shown': (r) => r.status === 200 && r.body.includes('Availability, week of') });
  const links = list.html().find('a[href*="/facilities/"]').toArray().map((a) => a.attr('href'));
  if (links.length) {
    const one = http.get(links[Math.floor(Math.random() * links.length)], { tags: { page: 'facility' } });
    check(one, { 'facility shown': (r) => r.status === 200 });
  }
  sleep(1); // a person reads the page before the next click
}
