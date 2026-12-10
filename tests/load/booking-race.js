import http from 'k6/http';
import { check } from 'k6';
import { Counter } from 'k6/metrics';

// Everyone books the same room for the same hour at the same moment. With the Lab 8 lock,
// exactly one booking is made and the rest get "already booked" (422). Two or more means a double booking.
const made = new Counter('bookings_made');
const refused = new Counter('bookings_refused');
const people = Number(__ENV.PEOPLE || 50);
export const options = {
  scenarios: { race: { executor: 'per-vu-iterations', vus: people, iterations: 1 } },
  thresholds: { bookings_made: ['count==1'] },
};
const BASE = __ENV.BASE || 'http://localhost:8000';
// 422 is the right answer for everyone who lost the race, so it does not count as failed.
http.setResponseCallback(http.expectedStatuses(200, 201, 422));
const json = { 'Content-Type': 'application/json', Accept: 'application/json' };

export function setup() {
  const token = http.post(`${BASE}/api/v1/tokens`, JSON.stringify({ email: 'staff@computing.example.test', password: 'password', device_name: 'k6' }), { headers: json }).json('token');
  const headers = { ...json, Authorization: `Bearer ${token}` };
  const facility = http.get(`${BASE}/api/v1/facilities`, { headers }).json('data')[0];
  // A Monday at 10:00 some random week in the future, so each run races for a free slot.
  const day = new Date(Date.UTC(2030, 0, 7 + 7 * Math.floor(Math.random() * 500)));
  const date = day.toISOString().slice(0, 10);
  return { headers, slot: { facility: facility.uuid, starts_at: `${date} 10:00:00`, ends_at: `${date} 11:00:00`, purpose: 'k6 race', attendees: 1 } };
}

export default function ({ headers, slot }) {
  const res = http.post(`${BASE}/api/v1/bookings`, JSON.stringify(slot), { headers });
  if (res.status === 201) made.add(1);
  if (res.status === 422) refused.add(1);
  check(res, { 'made or refused, never an error': (r) => r.status === 201 || r.status === 422 });
}
