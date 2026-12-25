import type { Product } from "@/lib/data";

export function toPlainText(value: string): string {
  return decodeHtmlEntities(value)
    .replace(/<[^>]*>/g, " ")
    .replace(/\s+/g, " ")
    .trim();
}

function decodeHtmlEntities(value: string): string {
  return value
    .replace(/&nbsp;/gi, " ")
    .replace(/&amp;/gi, "&")
    .replace(/&lt;/gi, "<")
    .replace(/&gt;/gi, ">")
    .replace(/&quot;/gi, '"')
    .replace(/&#39;|&apos;/gi, "'")
    .replace(/&#(\d+);/g, (_, code: string) => String.fromCodePoint(Number(code)))
    .replace(/&#x([\da-f]+);/gi, (_, code: string) => String.fromCodePoint(parseInt(code, 16)));
}

function escapeXml(value: string): string {
  return value
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&apos;");
}

function absoluteUrl(origin: string, path: string): string {
  return new URL(path, origin).toString();
}

function optionalField(name: "brand" | "gtin" | "mpn", value: string | null | undefined): string {
  const text = value?.trim();
  return text ? `      <g:${name}>${escapeXml(text)}</g:${name}>\n` : "";
}

function conditionField(value: Product["condition"]): string {
  return value && ["new", "used", "refurbished"].includes(value)
    ? `      <g:condition>${value}</g:condition>\n`
    : "";
}

function yesNoField(
  name: "identifier_exists" | "is_bundle",
  value: boolean | null | undefined,
): string {
  return value === null || value === undefined
    ? ""
    : `      <g:${name}>${value ? "yes" : "no"}</g:${name}>\n`;
}

export function buildMerchantFeed(products: Product[], origin: string): string {
  const items = products
    .filter((product) => product.name_de?.trim() && product.description_de?.trim())
    .map((product) => {
      const title = escapeXml(product.name_de.trim());
      const description = escapeXml(toPlainText(product.description_de ?? ""));
      const link = escapeXml(absoluteUrl(origin, `/product/${encodeURIComponent(product.slug)}`));
      const image = product.image_url?.trim()
        ? escapeXml(absoluteUrl(origin, product.image_url))
        : "";
      const availability = product.stock > 0 ? "in_stock" : "out_of_stock";

      return [
        "    <item>",
        `      <g:id>${escapeXml(product.id)}</g:id>`,
        `      <title>${title}</title>`,
        `      <description>${description}</description>`,
        `      <link>${link}</link>`,
        image ? `      <g:image_link>${image}</g:image_link>` : "",
        `      <g:price>${product.price_eur.toFixed(2)} EUR</g:price>`,
        `      <g:availability>${availability}</g:availability>`,
        conditionField(product.condition),
        optionalField("brand", product.brand),
        optionalField("gtin", product.gtin),
        optionalField("mpn", product.mpn),
        yesNoField("identifier_exists", product.identifier_exists),
        yesNoField("is_bundle", product.is_bundle),
        "    </item>",
      ]
        .filter(Boolean)
        .join("\n");
    })
    .join("\n");

  return `<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0" xmlns:g="http://base.google.com/ns/1.0">
  <channel>
    <title>GARTEN-GESPANN Produkte</title>
    <link>${escapeXml(origin)}</link>
    <description>Produktfluss für Google Merchant Center</description>
${items}
  </channel>
</rss>
`;
}
