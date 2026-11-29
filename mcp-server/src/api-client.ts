import axios, { AxiosInstance } from "axios";
import pino from "pino";

const logger = pino();

export interface ApiResponse<T> {
  success: boolean;
  data?: T;
  error?: string;
  message?: string;
}

export class ApiClient {
  private client: AxiosInstance;
  private apiKey: string;
  private apiUrl: string;

  constructor() {
    this.apiKey = process.env.MCP_API_KEY || "";
    this.apiUrl = process.env.MCP_API_URL || "http://localhost:8000/api";

    if (!this.apiKey) {
      logger.warn("⚠️  MCP_API_KEY not set. Using empty key.");
    }

    this.client = axios.create({
      baseURL: this.apiUrl,
      timeout: 30000,
      headers: {
        "Content-Type": "application/json",
        "User-Agent": "PackspaceuiMCPServer/1.0",
        ...(this.apiKey && { Authorization: `Bearer ${this.apiKey}` }),
      },
    });

    // Add response logging
    this.client.interceptors.response.use(
      (response) => {
        logger.debug(
          { status: response.status, url: response.config.url },
          "API response"
        );
        return response;
      },
      (error) => {
        logger.error(
          { status: error.response?.status, url: error.config?.url },
          "API error"
        );
        throw error;
      }
    );
  }

  /**
   * Health check
   */
  async healthCheck(): Promise<string> {
    try {
      const response = await this.client.get("/mcp/health");
      return `✅ MCP Server connected to API\nAPI URL: ${this.apiUrl}\nStatus: OK`;
    } catch (error) {
      return `❌ Connection failed\nAPI URL: ${this.apiUrl}\nError: ${
        error instanceof Error ? error.message : String(error)
      }`;
    }
  }

  /**
   * Get orders
   */
  async getOrders(
    limit: number = 50,
    offset: number = 0,
    status?: string
  ): Promise<ApiResponse<any>> {
    const params: Record<string, any> = { limit, offset };
    if (status) params.status = status;

    const response = await this.client.get("/mcp/orders", { params });
    return response.data;
  }

  /**
   * Get specific order
   */
  async getOrder(orderId: string): Promise<ApiResponse<any>> {
    const response = await this.client.get(`/mcp/orders/${orderId}`);
    return response.data;
  }

  /**
   * Get clients
   */
  async getClients(
    limit: number = 50,
    offset: number = 0,
    search?: string
  ): Promise<ApiResponse<any>> {
    const params: Record<string, any> = { limit, offset };
    if (search) params.search = search;

    const response = await this.client.get("/mcp/clients", { params });
    return response.data;
  }

  /**
   * Get specific client
   */
  async getClient(clientId: string): Promise<ApiResponse<any>> {
    const response = await this.client.get(`/mcp/clients/${clientId}`);
    return response.data;
  }

  /**
   * Get products
   */
  async getProducts(
    limit: number = 50,
    offset: number = 0,
    category?: string,
    search?: string
  ): Promise<ApiResponse<any>> {
    const params: Record<string, any> = { limit, offset };
    if (category) params.category = category;
    if (search) params.search = search;

    const response = await this.client.get("/mcp/products", { params });
    return response.data;
  }

  /**
   * Get revenue report
   */
  async getRevenueReport(period: string): Promise<ApiResponse<any>> {
    const response = await this.client.get("/mcp/reports/revenue", {
      params: { period },
    });
    return response.data;
  }

  /**
   * Get sales report
   */
  async getSalesReport(period: string): Promise<ApiResponse<any>> {
    const response = await this.client.get("/mcp/reports/sales", {
      params: { period },
    });
    return response.data;
  }

  /**
   * Get analytics report
   */
  async getAnalyticsReport(): Promise<ApiResponse<any>> {
    const response = await this.client.get("/mcp/reports/analytics");
    return response.data;
  }
}
