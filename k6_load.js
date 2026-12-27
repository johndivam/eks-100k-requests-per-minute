import http from 'k6/http';
import { check } from 'k6';

const BASE = 'http://localhost:8080';

export const options = {
  scenarios: {
    form: {
      executor: 'constant-arrival-rate',
      rate: Number(__ENV.RATE || 10),   // iterations/s, each is about 2 requests
      timeUnit: '1s',
      duration: '2m',
      preAllocatedVUs: 50,
      maxVUs: 300,
    },
  },
  thresholds: {
    http_req_failed: ['rate<0.01'],
    http_req_duration: ['p(95)<500'],
  },
};

export default function () {
  const page = http.get(`${BASE}/`);
  if (!check(page, { 'page 200': (r) => r.status === 200 })) return;

  // submitForm keeps the hidden CSRF token and the session cookie
  const res = page.submitForm({
    formSelector: 'form',
    fields: {
      name: 'Load Test',
      phone: '0600000000',
      email: `test${__VU}-${__ITER}@example.com`,
      message: 'hello from k6',
    },
  });
  check(res, { 'submit ok': (r) => r.status === 200 });
}