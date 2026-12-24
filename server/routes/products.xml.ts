import { eventHandler, setResponseHeader, setResponseStatus } from "nitro/h3";
import { buildMerchantFeed } from "../../src/lib/merchant-feed";
import type { Product } from "../../src/lib/data";
import { normalizeProductMedia } from "../../src/lib/product-media";

export default eventHandler(async (event) => {
  setResponseHeader(event, "Cache-Control", "no-store");
  setResponseHeader(event, "Content-Type", "application/xml; charset=utf-8");

  try {
    const origin = (process.env.VITE_API_BASE_URL ?? "").replace(/\/+$/, "");
    if (!origin) {
      throw new Error("VITE_API_BASE_URL ist nicht konfiguriert.");
    }

    const response = await fetch(`${origin}/api/products.php`, {
      headers: { Accept: "application/json" },
      cache: "no-store",
    });
    if (!response.ok) {
      throw new Error(`API antwortete mit HTTP ${response.status}.`);
    }

    const payload = (await response.json()) as { products?: Product[] };
    if (!Array.isArray(payload.products)) {
      throw new Error("Die API-Antwort enthält keine gültige Produktliste.");
    }

    return buildMerchantFeed(normalizeProductMedia(payload.products), origin);
  } catch (error) {
    console.error("products.xml konnte nicht erzeugt werden:", error);
    setResponseStatus(event, 502);
    setResponseHeader(event, "Content-Type", "text/plain; charset=utf-8");
    return "Produktfluss konnte nicht erzeugt werden.";
  }
});
