/**
 * cPanel / Passenger production entry for Next.js.
 * Set Application startup file = server.js in Setup Node.js App.
 */
const { createServer } = require("http");
const { parse } = require("url");
const next = require("next");

const dev = false;
const hostname = process.env.HOST || "0.0.0.0";
const port = parseInt(process.env.PORT || "3000", 10);

const app = next({ dev, hostname, port, dir: __dirname });
const handle = app.getRequestHandler();

app.prepare().then(() => {
  createServer(async (req, res) => {
    try {
      const parsedUrl = parse(req.url, true);
      await handle(req, res, parsedUrl);
    } catch (err) {
      console.error("Error handling", req.url, err);
      res.statusCode = 500;
      res.end("internal server error");
    }
  }).listen(port, hostname, () => {
    console.log(`Advocate Suite UI ready on http://${hostname}:${port}`);
  });
});
