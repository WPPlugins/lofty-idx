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
        title: "Sold Listings",
        path: "sold-listings",
        component: "SoldListings",
        visible: true,
      },
    ],
  },
];
