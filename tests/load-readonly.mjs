// Bounded, read-only production smoke test. Never submits orders or account data.
const target = 'https://e-digitshop.onlinewebshop.net/api/catalog';
const stages = [
  { concurrency: 1, requests: 10 },
  { concurrency: 3, requests: 30 },
  { concurrency: 5, requests: 50 },
  { concurrency: 10, requests: 100 },
];

const percentile = (sorted, fraction) =>
  sorted[Math.max(0, Math.ceil(sorted.length * fraction) - 1)];

for (const stage of stages) {
  let next = 0;
  const results = [];
  const started = performance.now();
  await Promise.all(Array.from({ length: stage.concurrency }, async () => {
    while (next < stage.requests) {
      next++;
      const requestStarted = performance.now();
      try {
        const response = await fetch(target, {
          method: 'GET',
          headers: { Accept: 'application/json' },
          signal: AbortSignal.timeout(12000),
        });
        const body = await response.arrayBuffer();
        results.push({
          status: response.status,
          ms: performance.now() - requestStarted,
          bytes: body.byteLength,
        });
      } catch (error) {
        results.push({ status: 0, ms: performance.now() - requestStarted, error: String(error) });
      }
    }
  }));

  const seconds = (performance.now() - started) / 1000;
  const latencies = results.map(result => result.ms).sort((a, b) => a - b);
  const statuses = Object.fromEntries(
    [...new Set(results.map(result => result.status))].map(status => [
      status,
      results.filter(result => result.status === status).length,
    ]),
  );
  const summary = {
    concurrency: stage.concurrency,
    requests: results.length,
    seconds: +seconds.toFixed(2),
    requestsPerSecond: +(results.length / seconds).toFixed(2),
    p50Ms: +percentile(latencies, 0.5).toFixed(0),
    p95Ms: +percentile(latencies, 0.95).toFixed(0),
    maxMs: +latencies.at(-1).toFixed(0),
    statuses,
    responseBytes: [...new Set(results.map(result => result.bytes).filter(Boolean))],
  };
  console.log(JSON.stringify(summary));
  if (results.some(result => result.status !== 200) || summary.p95Ms > 5000) {
    console.log('Stopped before the next stage because a request failed or p95 exceeded 5 s.');
    break;
  }
}
