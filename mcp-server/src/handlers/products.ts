import { ApiClient } from "../api-client.js";
import { formatters } from "../utils/formatters.js";

export class ProductsHandler {
  constructor(private api: ApiClient) {}

  async listProducts(args: any, language: string): Promise<string> {
    const limit = Math.min(args?.limit || 50, 100);
    const offset = args?.offset || 0;
    const category = args?.category;
    const search = args?.search;

    try {
      const response = await this.api.getProducts(limit, offset, category, search);

      if (!response.success) {
        return formatters.error(
          response.error || "Failed to fetch products",
          language
        );
      }

      const products = response.data || [];
      let formatted = "";

      if (language === "fr") {
        formatted = `📦 **Catalogue Produits** (${response.total} total)\n\n`;
        if (products.length === 0) {
          formatted += "Aucun produit trouvé.";
        } else {
          formatted += products
            .map(
              (p: any) =>
                `🔹 **${p.name}**\n` +
                `   • Prix: ${p.price} DH\n` +
                `   • Stock: ${p.stock} unités\n` +
                `   • Catégorie: ${p.category}\n` +
                `   • Description: ${p.description || "N/A"}`
            )
            .join("\n\n");
        }
      } else if (language === "ar") {
        formatted = `📦 **كتالوج المنتجات** (${response.total} إجمالي)\n\n`;
        if (products.length === 0) {
          formatted += "لم يتم العثور على منتجات.";
        } else {
          formatted += products
            .map(
              (p: any) =>
                `🔹 **${p.name}**\n` +
                `   • السعر: ${p.price} درهم\n` +
                `   • المخزون: ${p.stock} وحدات\n` +
                `   • الفئة: ${p.category}\n` +
                `   • الوصف: ${p.description || "N/A"}`
            )
            .join("\n\n");
        }
      } else {
        formatted = `📦 **Product Catalog** (${response.total} total)\n\n`;
        if (products.length === 0) {
          formatted += "No products found.";
        } else {
          formatted += products
            .map(
              (p: any) =>
                `🔹 **${p.name}**\n` +
                `   • Price: ${p.price} DH\n` +
                `   • Stock: ${p.stock} units\n` +
                `   • Category: ${p.category}\n` +
                `   • Description: ${p.description || "N/A"}`
            )
            .join("\n\n");
        }
      }

      return formatted;
    } catch (error) {
      return formatters.error(
        `Failed to fetch products: ${
          error instanceof Error ? error.message : String(error)
        }`,
        language
      );
    }
  }
}
