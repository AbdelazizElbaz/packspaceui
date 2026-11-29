import { ApiClient } from "../api-client.js";
import { formatters } from "../utils/formatters.js";

export class ReportsHandler {
  constructor(private api: ApiClient) {}

  async getRevenueReport(period: string, language: string): Promise<string> {
    try {
      const response = await this.api.getRevenueReport(period);

      if (!response.success) {
        return formatters.error(
          response.error || "Failed to fetch revenue report",
          language
        );
      }

      const data = response.data;

      if (language === "fr") {
        return (
          `💰 **Rapport Chiffre d'Affaires - ${formatters.getPeriodFr(period)}**\n\n` +
          `📊 **Résumé:**\n` +
          `• Chiffre d'affaires: **${data.total_revenue} DH**\n` +
          `• Nombre de commandes: **${data.order_count}**\n` +
          `• Panier moyen: **${data.avg_order_value} DH**\n\n` +
          `📈 **Par Statut:**\n${
            data.by_status
              .map(
                (s: any) =>
                  `   • ${formatters.getStatusFr(s.status)}: ${s.count} commandes - ${s.total} DH`
              )
              .join("\n")
          }\n\n` +
          `📅 Période: ${formatters.formatDate(data.from, "fr")} à ${formatters.formatDate(
            data.to,
            "fr"
          )}`
        );
      } else if (language === "ar") {
        return (
          `💰 **تقرير الإيرادات - ${formatters.getPeriodAr(period)}**\n\n` +
          `📊 **الملخص:**\n` +
          `• الإيرادات: **${data.total_revenue} درهم**\n` +
          `• عدد الطلبات: **${data.order_count}**\n` +
          `• متوسط قيمة الطلب: **${data.avg_order_value} درهم**\n\n` +
          `📈 **حسب الحالة:**\n${
            data.by_status
              .map(
                (s: any) =>
                  `   • ${formatters.getStatusAr(s.status)}: ${s.count} طلبات - ${s.total} درهم`
              )
              .join("\n")
          }\n\n` +
          `📅 الفترة: من ${formatters.formatDate(data.from, "ar")} إلى ${formatters.formatDate(
            data.to,
            "ar"
          )}`
        );
      } else {
        return (
          `💰 **Revenue Report - ${formatters.getPeriodEn(period)}**\n\n` +
          `📊 **Summary:**\n` +
          `• Total Revenue: **${data.total_revenue} DH**\n` +
          `• Order Count: **${data.order_count}**\n` +
          `• Average Order Value: **${data.avg_order_value} DH**\n\n` +
          `📈 **By Status:**\n${
            data.by_status
              .map(
                (s: any) =>
                  `   • ${formatters.getStatusEn(s.status)}: ${s.count} orders - ${s.total} DH`
              )
              .join("\n")
          }\n\n` +
          `📅 Period: ${formatters.formatDate(data.from, "en")} to ${formatters.formatDate(
            data.to,
            "en"
          )}`
        );
      }
    } catch (error) {
      return formatters.error(
        `Failed to fetch revenue report: ${
          error instanceof Error ? error.message : String(error)
        }`,
        language
      );
    }
  }

  async getSalesReport(period: string, language: string): Promise<string> {
    try {
      const response = await this.api.getSalesReport(period);

      if (!response.success) {
        return formatters.error(
          response.error || "Failed to fetch sales report",
          language
        );
      }

      const data = response.data;
      const topClients = data.top_clients || [];

      if (language === "fr") {
        return (
          `📊 **Rapport Ventes - ${formatters.getPeriodFr(period)}**\n\n` +
          `🏆 **Top Clients:**\n${
            topClients
              .slice(0, 10)
              .map(
                (c: any, i: number) =>
                  `${i + 1}. ${c.client_id} - ${c.total} DH (${c.count} commandes)`
              )
              .join("\n")
          }`
        );
      } else if (language === "ar") {
        return (
          `📊 **تقرير المبيعات - ${formatters.getPeriodAr(period)}**\n\n` +
          `🏆 **أفضل العملاء:**\n${
            topClients
              .slice(0, 10)
              .map(
                (c: any, i: number) =>
                  `${i + 1}. ${c.client_id} - ${c.total} درهم (${c.count} طلبات)`
              )
              .join("\n")
          }`
        );
      } else {
        return (
          `📊 **Sales Report - ${formatters.getPeriodEn(period)}**\n\n` +
          `🏆 **Top Clients:**\n${
            topClients
              .slice(0, 10)
              .map(
                (c: any, i: number) =>
                  `${i + 1}. ${c.client_id} - ${c.total} DH (${c.count} orders)`
              )
              .join("\n")
          }`
        );
      }
    } catch (error) {
      return formatters.error(
        `Failed to fetch sales report: ${
          error instanceof Error ? error.message : String(error)
        }`,
        language
      );
    }
  }

  async getAnalyticsReport(language: string): Promise<string> {
    try {
      const response = await this.api.getAnalyticsReport();

      if (!response.success) {
        return formatters.error(
          response.error || "Failed to fetch analytics",
          language
        );
      }

      const summary = response.data.summary || {};

      if (language === "fr") {
        return (
          `📈 **Analytiques Entreprise**\n\n` +
          `🎯 **Aperçu:**\n` +
          `• Total commandes: **${summary.total_orders}**\n` +
          `• Total clients: **${summary.total_clients}**\n` +
          `• Chiffre d'affaires: **${summary.total_revenue} DH**\n` +
          `• Commandes 30 jours: **${summary.orders_30_days}**\n` +
          `• Revenue 30 jours: **${summary.revenue_30_days} DH**`
        );
      } else if (language === "ar") {
        return (
          `📈 **تحليلات الأعمال**\n\n` +
          `🎯 **نظرة عامة:**\n` +
          `• إجمالي الطلبات: **${summary.total_orders}**\n` +
          `• إجمالي العملاء: **${summary.total_clients}**\n` +
          `• إجمالي الإيرادات: **${summary.total_revenue} درهم**\n` +
          `• الطلبات 30 يوم: **${summary.orders_30_days}**\n` +
          `• الإيرادات 30 يوم: **${summary.revenue_30_days} درهم**`
        );
      } else {
        return (
          `📈 **Business Analytics**\n\n` +
          `🎯 **Overview:**\n` +
          `• Total orders: **${summary.total_orders}**\n` +
          `• Total clients: **${summary.total_clients}**\n` +
          `• Total revenue: **${summary.total_revenue} DH**\n` +
          `• Orders (30d): **${summary.orders_30_days}**\n` +
          `• Revenue (30d): **${summary.revenue_30_days} DH**`
        );
      }
    } catch (error) {
      return formatters.error(
        `Failed to fetch analytics: ${
          error instanceof Error ? error.message : String(error)
        }`,
        language
      );
    }
  }
}
