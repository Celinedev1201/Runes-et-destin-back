import http from "node:http";
import https from "node:https";
import fs from "node:fs";

const certs = process.env.RUNES_TLS_DIR || "/test-certs";
const port = Number(process.env.RUNES_MAIL_PORT || 8080);
let mails = [];
let nextStatus = 201;

function json(response, status, value) {
  response.writeHead(status, { "Content-Type": "application/json", Connection: "close" });
  response.end(JSON.stringify(value));
}

async function body(request) {
  let content = "";
  for await (const chunk of request) {
    content += chunk;
    if (content.length > 1024 * 1024) throw new Error("Request too large");
  }
  return content ? JSON.parse(content) : {};
}

const smtp = https.createServer({
  key: fs.readFileSync(`${certs}/server.key`),
  cert: fs.readFileSync(`${certs}/server.pem`),
}, async (request, response) => {
  try {
    if (request.method !== "POST" || request.url !== "/v3/smtp/email") return json(response, 404, {});
    const data = await body(request);
    if (!data.to?.length || !data.to.every(to => to.email?.endsWith(".test"))) {
      return json(response, 422, { message: "Test recipients must use .test" });
    }
    const status = nextStatus;
    nextStatus = 201;
    if (status >= 200 && status < 300) mails.push(data);
    json(response, status, { messageId: `mock-${mails.length}`, message: "Local test response" });
  } catch (error) {
    json(response, 400, { message: error.message });
  }
});

const proxy = http.createServer(async (request, response) => {
  try {
    if (request.method === "GET" && request.url === "/health") {
      return json(response, 200, { service: "runes-brevo-mock", outbound: false });
    }
    if (request.method === "POST" && request.url === "/__test/reset") {
      mails = []; nextStatus = 201;
      return json(response, 200, { success: true });
    }
    if (request.method === "GET" && request.url === "/__test/mails") {
      return json(response, 200, { mails });
    }
    if (request.method === "POST" && request.url === "/__test/failure") {
      const data = await body(request);
      if (!Number.isInteger(data.status) || data.status < 400 || data.status > 599) return json(response, 400, {});
      nextStatus = data.status;
      return json(response, 200, { success: true });
    }
    json(response, 404, {});
  } catch (error) {
    json(response, 400, { message: error.message });
  }
});

// Le proxy termine la connexion TLS localement ; il ne transfère rien à Internet.
proxy.on("connect", (request, socket, head) => {
  socket.on("error", () => {});
  if (request.url !== "api.brevo.com:443") {
    socket.end("HTTP/1.1 403 Forbidden\r\nConnection: close\r\n\r\n");
    return;
  }
  socket.write("HTTP/1.1 200 Connection Established\r\n\r\n");
  if (head.length) socket.unshift(head);
  smtp.emit("connection", socket);
});

proxy.listen(port, "0.0.0.0", () => console.log(`Brevo mock ready on ${port}; no outbound delivery.`));
