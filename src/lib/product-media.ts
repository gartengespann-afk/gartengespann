import type { Product } from "@/lib/data";
import { productMediaMap } from "@/lib/product-media-map";

export function normalizeProductMedia(products: Product[]): Product[] {
  return products.map((product) => {
    const imageUrl = productMediaMap[product.slug];
    if (!imageUrl) return product;

    return {
      ...product,
      image_url: imageUrl,
      gallery: [imageUrl],
    };
  });
}
