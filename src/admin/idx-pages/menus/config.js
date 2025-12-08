export const Menus = [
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
        title: "Featured Listings",
        path: "featured-listings",
        component: "FeaturedListings",
        visible: true,
      },
      {
        title: "Listing Detail",
        path: "listing-detail",
        component: "ListingDetail",
        visible: true,
      },
      {
        title: "Sold Listings",
        path: "sold-listings",
        component: "SoldListings",
        visible: true,
      },
      {
        title: "Sold Listing Detail",
        path: "sold-listing-detail",
        component: "SoldListingDetail",
        visible: true,
      },
    ],
  },
  {
    title: "Marketing",
    visible: true,
    items: [
      {
        title: "Market Report Collection",
        path: "market-report-collection",
        component: "MarketReport",
        visible: true,
      }
    ],
  },
  {
    title: "Lead Capture",
    visible: true,
    items: [
      {
        title: "Lead Center",
        path: "lead-center",
        component: "LeadCenter",
        visible: true,
      },
      {
        title: "Password Reset",
        path: "password-reset",
        component: "PasswordReset",
        visible: true,
      }
    ],
  },
];
