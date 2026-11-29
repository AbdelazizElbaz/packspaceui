import { Server } from "@modelcontextprotocol/sdk/server/index.js";
import {
  ListResourcesRequestSchema,
  ReadResourceRequestSchema,
  ListToolsRequestSchema,
  CallToolRequestSchema,
  TextContent,
  Tool,
} from "@modelcontextprotocol/sdk/types.js";
import { StdioServerTransport } from "@modelcontextprotocol/sdk/server/stdio.js";
import pino from "pino";
import { ApiClient } from "./api-client.js";
import { OrdersHandler } from "./handlers/orders.js";
import { ClientsHandler } from "./handlers/clients.js";
import { ProductsHandler } from "./handlers/products.js";
import { ReportsHandler } from "./handlers/reports.js";

// Logger
const logger = pino(
  pino.transport({
    target: "pino-pretty",
    options: {
      colorize: true,
      translateTime: "SYS:standard",
    },
  })
);

// Initialize API client
const apiClient = new ApiClient();

// Initialize handlers
const ordersHandler = new OrdersHandler(apiClient);
const clientsHandler = new ClientsHandler(apiClient);
const productsHandler = new ProductsHandler(apiClient);
const reportsHandler = new ReportsHandler(apiClient);

// Create MCP Server
const server = new Server({
  name: "packspaceui-mcp",
  version: "1.0.0",
});

/**
 * List available tools
 */
server.setRequestHandler(ListToolsRequestSchema, async () => {
  const tools: Tool[] = [
    // Orders Tools
    {
      name: "list_orders",
      description: "List all orders with filtering and pagination",
      inputSchema: {
        type: "object" as const,
        properties: {
          status: {
            type: "string",
            description: "Filter by status (pending, confirmed, delivered, cancelled)",
            enum: ["pending", "confirmed", "delivered", "cancelled"],
          },
          limit: {
            type: "number",
            description: "Limit results (default: 50, max: 100)",
          },
          offset: {
            type: "number",
            description: "Pagination offset (default: 0)",
          },
          language: {
            type: "string",
            description: "Response language (fr, ar, en)",
            enum: ["fr", "ar", "en"],
          },
        },
      },
    },
    {
      name: "get_order",
      description: "Get detailed information about a specific order",
      inputSchema: {
        type: "object" as const,
        properties: {
          order_id: {
            type: "string",
            description: "Order ID or reference",
          },
          language: {
            type: "string",
            description: "Response language (fr, ar, en)",
            enum: ["fr", "ar", "en"],
          },
        },
        required: ["order_id"],
      },
    },

    // Clients Tools
    {
      name: "list_clients",
      description: "List all clients with their order history",
      inputSchema: {
        type: "object" as const,
        properties: {
          search: {
            type: "string",
            description: "Search by name or email",
          },
          limit: {
            type: "number",
            description: "Limit results (default: 50, max: 100)",
          },
          offset: {
            type: "number",
            description: "Pagination offset (default: 0)",
          },
          language: {
            type: "string",
            description: "Response language (fr, ar, en)",
            enum: ["fr", "ar", "en"],
          },
        },
      },
    },
    {
      name: "get_client",
      description: "Get detailed information about a specific client",
      inputSchema: {
        type: "object" as const,
        properties: {
          client_id: {
            type: "string",
            description: "Client ID or email",
          },
          language: {
            type: "string",
            description: "Response language (fr, ar, en)",
            enum: ["fr", "ar", "en"],
          },
        },
        required: ["client_id"],
      },
    },

    // Products Tools
    {
      name: "list_products",
      description: "List all available products with inventory",
      inputSchema: {
        type: "object" as const,
        properties: {
          category: {
            type: "string",
            description: "Filter by category",
          },
          search: {
            type: "string",
            description: "Search by product name",
          },
          limit: {
            type: "number",
            description: "Limit results (default: 50, max: 100)",
          },
          language: {
            type: "string",
            description: "Response language (fr, ar, en)",
            enum: ["fr", "ar", "en"],
          },
        },
      },
    },

    // Reports Tools
    {
      name: "get_revenue_report",
      description: "Generate revenue report for a time period",
      inputSchema: {
        type: "object" as const,
        properties: {
          period: {
            type: "string",
            description: "Time period (day, week, month, year)",
            enum: ["day", "week", "month", "year"],
          },
          language: {
            type: "string",
            description: "Response language (fr, ar, en)",
            enum: ["fr", "ar", "en"],
          },
        },
        required: ["period"],
      },
    },
    {
      name: "get_sales_report",
      description: "Generate sales report with top clients",
      inputSchema: {
        type: "object" as const,
        properties: {
          period: {
            type: "string",
            description: "Time period (day, week, month, year)",
            enum: ["day", "week", "month", "year"],
          },
          language: {
            type: "string",
            description: "Response language (fr, ar, en)",
            enum: ["fr", "ar", "en"],
          },
        },
        required: ["period"],
      },
    },
    {
      name: "get_analytics_report",
      description: "Get overall business analytics and metrics",
      inputSchema: {
        type: "object" as const,
        properties: {
          language: {
            type: "string",
            description: "Response language (fr, ar, en)",
            enum: ["fr", "ar", "en"],
          },
        },
      },
    },

    // System Tools
    {
      name: "health_check",
      description: "Check MCP server and API connectivity",
      inputSchema: {
        type: "object" as const,
        properties: {},
      },
    },
  ];

  return { tools };
});

/**
 * Handle tool calls
 */
server.setRequestHandler(CallToolRequestSchema, async (request) => {
  const { name, arguments: args } = request;
  const language = (args?.language as string) || "en";

  logger.info({ tool: name, args }, "Calling tool");

  try {
    switch (name) {
      // Orders
      case "list_orders":
        return {
          content: [
            {
              type: "text" as const,
              text: await ordersHandler.listOrders(args, language),
            },
          ],
        };

      case "get_order":
        return {
          content: [
            {
              type: "text" as const,
              text: await ordersHandler.getOrder(
                args?.order_id as string,
                language
              ),
            },
          ],
        };

      // Clients
      case "list_clients":
        return {
          content: [
            {
              type: "text" as const,
              text: await clientsHandler.listClients(args, language),
            },
          ],
        };

      case "get_client":
        return {
          content: [
            {
              type: "text" as const,
              text: await clientsHandler.getClient(
                args?.client_id as string,
                language
              ),
            },
          ],
        };

      // Products
      case "list_products":
        return {
          content: [
            {
              type: "text" as const,
              text: await productsHandler.listProducts(args, language),
            },
          ],
        };

      // Reports
      case "get_revenue_report":
        return {
          content: [
            {
              type: "text" as const,
              text: await reportsHandler.getRevenueReport(
                args?.period as string,
                language
              ),
            },
          ],
        };

      case "get_sales_report":
        return {
          content: [
            {
              type: "text" as const,
              text: await reportsHandler.getSalesReport(
                args?.period as string,
                language
              ),
            },
          ],
        };

      case "get_analytics_report":
        return {
          content: [
            {
              type: "text" as const,
              text: await reportsHandler.getAnalyticsReport(language),
            },
          ],
        };

      // System
      case "health_check":
        return {
          content: [
            {
              type: "text" as const,
              text: await apiClient.healthCheck(),
            },
          ],
        };

      default:
        return {
          content: [
            {
              type: "text" as const,
              text: `Unknown tool: ${name}`,
            },
          ],
          isError: true,
        };
    }
  } catch (error) {
    logger.error({ tool: name, error }, "Tool error");
    return {
      content: [
        {
          type: "text" as const,
          text: `Error calling tool ${name}: ${
            error instanceof Error ? error.message : String(error)
          }`,
        },
      ],
      isError: true,
    };
  }
});

/**
 * List resources (not used for MCP, but required by spec)
 */
server.setRequestHandler(ListResourcesRequestSchema, async () => {
  return {
    resources: [
      {
        uri: "packspaceui://orders",
        name: "Orders",
        description: "Access to business orders",
        mimeType: "application/json",
      },
      {
        uri: "packspaceui://clients",
        name: "Clients",
        description: "Access to client information",
        mimeType: "application/json",
      },
      {
        uri: "packspaceui://products",
        name: "Products",
        description: "Access to product catalog",
        mimeType: "application/json",
      },
      {
        uri: "packspaceui://reports",
        name: "Reports",
        description: "Business reports and analytics",
        mimeType: "application/json",
      },
    ],
  };
});

/**
 * Read resources
 */
server.setRequestHandler(ReadResourceRequestSchema, async (request) => {
  const { uri } = request;

  if (uri === "packspaceui://orders") {
    return {
      contents: [
        {
          uri,
          mimeType: "application/json",
          text: "Orders resource - use list_orders tool",
        },
      ],
    };
  }

  return {
    contents: [
      {
        uri,
        mimeType: "application/json",
        text: "Resource not found",
      },
    ],
  };
});

/**
 * Start server
 */
async function main() {
  const transport = new StdioServerTransport();
  await server.connect(transport);

  logger.info("🚀 Packspaceui MCP Server started");
  logger.info("Available tools: orders, clients, products, reports");
}

main().catch((error) => {
  logger.error({ error }, "Fatal error");
  process.exit(1);
});
