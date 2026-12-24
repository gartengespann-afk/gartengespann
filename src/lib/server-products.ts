import { createServerFn } from "@tanstack/react-start";
import { apiRequest } from "@/lib/api";
import type { Product } from "@/lib/data";
import { normalizeProductMedia } from "@/lib/product-media";

export const getProducts = createServerFn({ method: "GET" }).handler(async () => {
  const { products } = await apiRequest<{ products: Product[] }>("/api/products.php");
  return normalizeProductMedia(products);
});
