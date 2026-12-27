/**
 * Cloudflare Worker - Reverse Proxy Custom Domain (semar.cloud / gr14.web.id)
 * ke Container Docker Hugging Face Spaces (100% Gratis Tanpa Kartu Kredit)
 *
 * Cara Pakai di Cloudflare:
 * 1. Ganti nilai HF_ORIGIN di bawah dengan URL Direct Hugging Face Space Anda
 *    (contoh: "https://triascend-console-semar.hf.space")
 * 2. Pasang Worker Route di Cloudflare:
 *    - semar.cloud/*
 *    - gr14.web.id/*
 */

const HF_ORIGIN = "https://GANTI-USERNAME-DAN-NAMA-SPACE.hf.space";

export default {
  async fetch(request) {
    const incomingUrl = new URL(request.url);
    const targetOrigin = new URL(HF_ORIGIN);

    const proxyUrl = new URL(incomingUrl.pathname + incomingUrl.search, targetOrigin);

    const headers = new Headers(request.headers);
    headers.set("Host", targetOrigin.host);
    headers.set("X-Semar-Forwarded-Host", incomingUrl.host);
    headers.set("X-Forwarded-Host", incomingUrl.host);
    headers.set("X-Forwarded-Proto", "https");

    const proxyRequest = new Request(proxyUrl.toString(), {
      method: request.method,
      headers,
      body: ["GET", "HEAD"].includes(request.method) ? null : request.body,
      redirect: "manual",
    });

    const response = await fetch(proxyRequest);
    const responseHeaders = new Headers(response.headers);

    // Pastikan header redirect (Location) tetap berada di domain kustom (semar.cloud / gr14.web.id)
    const location = responseHeaders.get("Location");
    if (location && location.includes(targetOrigin.host)) {
      responseHeaders.set(
        "Location",
        location.replace(targetOrigin.origin, incomingUrl.origin)
      );
    }

    return new Response(response.body, {
      status: response.status,
      statusText: response.statusText,
      headers: responseHeaders,
    });
  },
};
