export const Menus = [
  {
    title: "ShortCode",
    visible: true,
    items: [
      {
        title: "ShortCode Log",
        path: "shortcode-log",
        component: "ShortCodeLog",
        visible: true,
      },
    ],
  },
  {
    title: "Listings",
    visible: true,
    items: [
      {
        title: "Search",
        path: "search-page",
        component: "SearchPage",
        visible: true,
      },
      {
        title: "Quick Search",
        path: "quick-search",
        component: "QuickSearch",
        visible: true,
      },
      {
        title: "Featured Listings",
        path: "featured-listings",
        component: "FeaturedListings",
        visible: true,
      }, 
      {
        title: "Sold Listings",
        path: "sold-listings",
        component: "SoldListings",
        visible: true,
      },
    ],
  },
  {
    title: "Marketing",
    visible: true,
    items: [
      {
        title: "Market Report",
        path: "market-report",
        component: "MarketReport",
        visible: true,
      },
    ],
  },
  {
    title: "Lead Capture",
    visible: true,
    items: [
      {
        title: "Home Valuation",
        path: "home-valuation",
        component: "HomeValuation",
        visible: true,
      },
    ],
  }
];
