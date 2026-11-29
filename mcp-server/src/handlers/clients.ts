import { ApiClient } from "../api-client.js";
import { formatters } from "../utils/formatters.js";

export class ClientsHandler {
  constructor(private api: ApiClient) {}

  async listClients(args: any, language: string): Promise<string> {
    const limit = Math.min(args?.limit || 50, 100);
    const offset = args?.offset || 0;
    const search = args?.search;

    try {
      const response = await this.api.getClients(limit, offset, search);

      if (!response.success) {
        return formatters.error(
          response.error || "Failed to fetch clients",
          language
        );
      }

      const clients = response.data || [];
      let formatted = "";

      if (language === "fr") {
        formatted = `👥 **Mes Clients** (${response.total} total)\n\n`;
        if (clients.length === 0) {
          formatted += "Aucun client trouvé.";
        } else {
          formatted += clients
            .map(
              (c: any) =>
                `🔹 **${c.name}**\n` +
                `   • Email: ${c.email}\n` +
                `   • Commandes: ${c.total_orders}\n` +
                `   • Total dépensé: ${c.total_spent} DH\n` +
                `   • Inscrit: ${formatters.formatDate(c.created_at, "fr")}`
            )
            .join("\n\n");
        }
      } else if (language === "ar") {
        formatted = `👥 **عملائي** (${response.total} إجمالي)\n\n`;
        if (clients.length === 0) {
          formatted += "لم يتم العثور على عملاء.";
        } else {
          formatted += clients
            .map(
              (c: any) =>
                `🔹 **${c.name}**\n` +
                `   • البريد الإلكتروني: ${c.email}\n` +
                `   • الطلبات: ${c.total_orders}\n` +
                `   • إجمالي المبلغ المنفق: ${c.total_spent} درهم\n` +
                `   • تاريخ التسجيل: ${formatters.formatDate(c.created_at, "ar")}`
            )
            .join("\n\n");
        }
      } else {
        formatted = `👥 **My Clients** (${response.total} total)\n\n`;
        if (clients.length === 0) {
          formatted += "No clients found.";
        } else {
          formatted += clients
            .map(
              (c: any) =>
                `🔹 **${c.name}**\n` +
                `   • Email: ${c.email}\n` +
                `   • Orders: ${c.total_orders}\n` +
                `   • Total spent: ${c.total_spent} DH\n` +
                `   • Joined: ${formatters.formatDate(c.created_at, "en")}`
            )
            .join("\n\n");
        }
      }

      return formatted;
    } catch (error) {
      return formatters.error(
        `Failed to fetch clients: ${
          error instanceof Error ? error.message : String(error)
        }`,
        language
      );
    }
  }

  async getClient(clientId: string, language: string): Promise<string> {
    try {
      const response = await this.api.getClient(clientId);

      if (!response.success) {
        return formatters.error("Client not found", language);
      }

      const client = response.data;

      if (language === "fr") {
        const recentOrders = (client.recent_orders || [])
          .map(
            (o: any) =>
              `   🔹 ${o.reference} - ${o.amount} DH - ${formatters.getStatusFr(
                o.status
              )}`
          )
          .join("\n");

        return (
          `👤 **Profil Client: ${client.name}**\n\n` +
          `• **Email:** ${client.email}\n` +
          `• **Téléphone:** ${client.phone || "N/A"}\n` +
          `• **Commandes:** ${client.total_orders}\n` +
          `• **Total dépensé:** ${client.total_spent} DH\n` +
          `• **Inscrit:** ${formatters.formatDate(client.created_at, "fr")}\n\n` +
          `📋 **Commandes récentes:**\n${recentOrders || "   Aucune commande"}`
        );
      } else if (language === "ar") {
        const recentOrders = (client.recent_orders || [])
          .map(
            (o: any) =>
              `   🔹 ${o.reference} - ${o.amount} درهم - ${formatters.getStatusAr(
                o.status
              )}`
          )
          .join("\n");

        return (
          `👤 **ملف العميل: ${client.name}**\n\n` +
          `• **البريد الإلكتروني:** ${client.email}\n` +
          `• **الهاتف:** ${client.phone || "N/A"}\n` +
          `• **الطلبات:** ${client.total_orders}\n` +
          `• **إجمالي المبلغ المنفق:** ${client.total_spent} درهم\n` +
          `• **تاريخ التسجيل:** ${formatters.formatDate(client.created_at, "ar")}\n\n` +
          `📋 **الطلبات الأخيرة:**\n${recentOrders || "   لا توجد طلبات"}`
        );
      } else {
        const recentOrders = (client.recent_orders || [])
          .map(
            (o: any) =>
              `   🔹 ${o.reference} - ${o.amount} DH - ${formatters.getStatusEn(
                o.status
              )}`
          )
          .join("\n");

        return (
          `👤 **Client Profile: ${client.name}**\n\n` +
          `• **Email:** ${client.email}\n` +
          `• **Phone:** ${client.phone || "N/A"}\n` +
          `• **Orders:** ${client.total_orders}\n` +
          `• **Total spent:** ${client.total_spent} DH\n` +
          `• **Joined:** ${formatters.formatDate(client.created_at, "en")}\n\n` +
          `📋 **Recent Orders:**\n${recentOrders || "   No orders"}`
        );
      }
    } catch (error) {
      return formatters.error(
        `Failed to fetch client: ${
          error instanceof Error ? error.message : String(error)
        }`,
        language
      );
    }
  }
}
