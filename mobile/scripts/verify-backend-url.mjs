const rawUrl = process.env.MATKA_WEB_URL;

if (!rawUrl) {
  console.error('MATKA_WEB_URL is required. Set it to the deployed HTTPS address before syncing or building an APK.');
  process.exit(1);
}

let backendUrl;

try {
  backendUrl = new URL(rawUrl);
} catch {
  console.error('MATKA_WEB_URL must be a valid absolute URL.');
  process.exit(1);
}

if (backendUrl.protocol !== 'https:') {
  console.error('MATKA_WEB_URL must use HTTPS.');
  process.exit(1);
}

const hostname = backendUrl.hostname.toLowerCase();
const reservedSuffixes = ['.example', '.example.com', '.example.net', '.example.org', '.invalid', '.test', '.localhost'];

if (
  hostname === 'localhost'
  || !hostname.includes('.')
  || reservedSuffixes.some((suffix) => hostname.endsWith(suffix))
  || ['example.com', 'example.net', 'example.org'].includes(hostname)
) {
  console.error('Replace the example host with your deployed domain before building.');
  process.exit(1);
}

if (backendUrl.username || backendUrl.password) {
  console.error('MATKA_WEB_URL must not contain embedded credentials.');
  process.exit(1);
}
