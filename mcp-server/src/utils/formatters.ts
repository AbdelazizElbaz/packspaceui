/**
 * Multi-language formatting utilities
 */

export const formatters = {
  /**
   * Format date in different languages
   */
  formatDate(date: string | Date, language: string = "en"): string {
    const d = new Date(date);

    if (language === "fr") {
      return new Intl.DateTimeFormat("fr-FR", {
        year: "numeric",
        month: "long",
        day: "numeric",
        hour: "2-digit",
        minute: "2-digit",
      }).format(d);
    } else if (language === "ar") {
      return new Intl.DateTimeFormat("ar-MA", {
        year: "numeric",
        month: "long",
        day: "numeric",
        hour: "2-digit",
        minute: "2-digit",
      }).format(d);
    } else {
      return new Intl.DateTimeFormat("en-US", {
        year: "numeric",
        month: "long",
        day: "numeric",
        hour: "2-digit",
        minute: "2-digit",
      }).format(d);
    }
  },

  /**
   * Format order status in French
   */
  getStatusFr(status: string): string {
    const statusMap: Record<string, string> = {
      pending: "⏳ En attente",
      confirmed: "✅ Confirmée",
      processing: "⚙️ En traitement",
      shipped: "📦 Expédiée",
      delivered: "🎉 Livrée",
      cancelled: "❌ Annulée",
      failed: "⚠️ Échec",
    };
    return statusMap[status] || status;
  },

  /**
   * Format order status in Arabic
   */
  getStatusAr(status: string): string {
    const statusMap: Record<string, string> = {
      pending: "⏳ قيد الانتظار",
      confirmed: "✅ مؤكدة",
      processing: "⚙️ قيد المعالجة",
      shipped: "📦 مُرسلة",
      delivered: "🎉 مُسلَّمة",
      cancelled: "❌ ملغاة",
      failed: "⚠️ فشل",
    };
    return statusMap[status] || status;
  },

  /**
   * Format order status in English
   */
  getStatusEn(status: string): string {
    const statusMap: Record<string, string> = {
      pending: "⏳ Pending",
      confirmed: "✅ Confirmed",
      processing: "⚙️ Processing",
      shipped: "📦 Shipped",
      delivered: "🎉 Delivered",
      cancelled: "❌ Cancelled",
      failed: "⚠️ Failed",
    };
    return statusMap[status] || status;
  },

  /**
   * Format period in French
   */
  getPeriodFr(period: string): string {
    const periodMap: Record<string, string> = {
      day: "Aujourd'hui",
      week: "Cette semaine",
      month: "Ce mois",
      year: "Cette année",
    };
    return periodMap[period] || period;
  },

  /**
   * Format period in Arabic
   */
  getPeriodAr(period: string): string {
    const periodMap: Record<string, string> = {
      day: "اليوم",
      week: "هذا الأسبوع",
      month: "هذا الشهر",
      year: "هذا العام",
    };
    return periodMap[period] || period;
  },

  /**
   * Format period in English
   */
  getPeriodEn(period: string): string {
    const periodMap: Record<string, string> = {
      day: "Today",
      week: "This week",
      month: "This month",
      year: "This year",
    };
    return periodMap[period] || period;
  },

  /**
   * Format error message
   */
  error(message: string, language: string = "en"): string {
    if (language === "fr") {
      return `❌ **Erreur:** ${message}`;
    } else if (language === "ar") {
      return `❌ **خطأ:** ${message}`;
    } else {
      return `❌ **Error:** ${message}`;
    }
  },

  /**
   * Format currency
   */
  formatCurrency(amount: number, language: string = "en"): string {
    if (language === "fr") {
      return new Intl.NumberFormat("fr-FR", {
        style: "currency",
        currency: "MAD",
      }).format(amount);
    } else if (language === "ar") {
      return new Intl.NumberFormat("ar-MA", {
        style: "currency",
        currency: "MAD",
      }).format(amount);
    } else {
      return new Intl.NumberFormat("en-US", {
        style: "currency",
        currency: "MAD",
      }).format(amount);
    }
  },

  /**
   * Format number
   */
  formatNumber(num: number, language: string = "en"): string {
    if (language === "fr" || language === "ar") {
      return new Intl.NumberFormat(language === "fr" ? "fr-FR" : "ar-MA").format(num);
    } else {
      return new Intl.NumberFormat("en-US").format(num);
    }
  },
};
