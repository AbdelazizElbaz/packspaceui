import { ApiClient } from "../api-client.js";
import { formatters } from "../utils/formatters.js";

export class OrdersHandler {
  constructor(private api: ApiClient) {}

  async listOrders(args: any, language: string): Promise<string> {
    const limit = Math.min(args?.limit || 50, 100);
    const offset = args?.offset || 0;
    const status = args?.status;

    try {
      const response = await this.api.getOrders(limit, offset, status);

      if (!response.success) {
        return formatters.error(response.error || "Failed to fetch orders", language);
      }

      const orders = response.data || [];
      let formatted = "";

      if (language === "fr") {
        formatted = `📋 **Mes Commandes** (${response.total} total)\n\n`;
        if (orders.length === 0) {
          formatted += "Aucune commande trouvée.";
        } else {
          formatted += orders
            .map(
              (o: any) =>
                `🔹 **${o.reference}**\n` +
                `   • Client: ${o.client_name}\n` +
                `   • Montant: ${o.total_amount} DH\n` +
                `   • Statut: ${formatters.getStatusFr(o.status)}\n` +
                `   • Date: ${formatters.formatDate(o.created_at, "fr")}`
            )
            .join("\n\n");
        }
      } else if (language === "ar") {
        formatted = `📋 **طلباتي** (${response.total} إجمالي)\n\n`;
        if (orders.length === 0) {
          formatted += "لم يتم العثور على طلبات.";
        } else {
          formatted += orders
            .map(
              (o: any) =>
                `🔹 **${o.reference}**\n` +
                `   • العميل: ${o.client_name}\n` +
                `   • المبلغ: ${o.total_amount} درهم\n` +
                `   • الحالة: ${formatters.getStatusAr(o.status)}\n` +
                `   • التاريخ: ${formatters.formatDate(o.created_at, "ar")}`
            )
            .join("\n\n");
        }
      } else {
        formatted = `📋 **My Orders** (${response.total} total)\n\n`;
        if (orders.length === 0) {
          formatted += "No orders found.";
        } else {
          formatted += orders
            .map(
              (o: any) =>
                `🔹 **${o.reference}**\n` +
                `   • Client: ${o.client_name}\n` +
                `   • Amount: ${o.total_amount} DH\n` +
                `   • Status: ${formatters.getStatusEn(o.status)}\n` +
                `   • Date: ${formatters.formatDate(o.created_at, "en")}`
            )
            .join("\n\n");
        }
      }

      return formatted;
    } catch (error) {
      return formatters.error(
        `Failed to fetch orders: ${
          error instanceof Error ? error.message : String(error)
        }`,
        language
      );
    }
  }

  async getOrder(orderId: string, language: string): Promise<string> {
    try {
      const response = await this.api.getOrder(orderId);

      if (!response.success) {
        return formatters.error("Order not found", language);
      }

      const order = response.data;

      if (language === "fr") {
        return (
          `📦 **Détails Commande: ${order.reference}**\n\n` +
          `• **ID:** ${order.id}\n` +
          `• **Client:** ${order.client?.name || "N/A"}\n` +
          `• **Montant:** ${order.total_amount} DH\n` +
          `• **Statut:** ${formatters.getStatusFr(order.status)}\n` +
          `• **Créée:** ${formatters.formatDate(order.created_at, "fr")}\n` +
          `• **Mise à jour:** ${formatters.formatDate(order.updated_at, "fr")}`
        );
      } else if (language === "ar") {
        return (
          `📦 **تفاصيل الطلب: ${order.reference}**\n\n` +
          `• **المعرف:** ${order.id}\n` +
          `• **العميل:** ${order.client?.name || "N/A"}\n` +
          `• **المبلغ:** ${order.total_amount} درهم\n` +
          `• **الحالة:** ${formatters.getStatusAr(order.status)}\n` +
          `• **تم الإنشاء:** ${formatters.formatDate(order.created_at, "ar")}\n` +
          `• **آخر تحديث:** ${formatters.formatDate(order.updated_at, "ar")}`
        );
      } else {
        return (
          `📦 **Order Details: ${order.reference}**\n\n` +
          `• **ID:** ${order.id}\n` +
          `• **Client:** ${order.client?.name || "N/A"}\n` +
          `• **Amount:** ${order.total_amount} DH\n` +
          `• **Status:** ${formatters.getStatusEn(order.status)}\n` +
          `• **Created:** ${formatters.formatDate(order.created_at, "en")}\n` +
          `• **Updated:** ${formatters.formatDate(order.updated_at, "en")}`
        );
      }
    } catch (error) {
      return formatters.error(
        `Failed to fetch order: ${
          error instanceof Error ? error.message : String(error)
        }`,
        language
      );
    }
  }
}
