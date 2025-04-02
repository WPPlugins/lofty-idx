export const initConfigItems = (config) => {
  return [
    {
      key: "title",
      inputType: "text",
      label: "Title",
      value: config.title,
      maxLength: 100,
    },
    {
      key: "show_new",
      inputType: "radio",
      label: "Display New Listings (Last 30 Days)",
      value: config.show_new,
      options: [
        { label: "Yes", value: true },
        { label: "No", value: false },
      ],
    },
    {
      key: "show_pending",
      inputType: "radio",
      label: "Display Pending Listings",
      value: config.show_pending,
      options: [
        { label: "Yes", value: true },
        { label: "No", value: false },
      ],
    },
    {
      key: "show_sold",
      inputType: "radio",
      label: "Display Sold Listings (Last 30 Days)",
      value: config.show_sold,
      options: [
        { label: "Yes", value: true },
        { label: "No", value: false },
      ],
    },
  ];
};

export const defaultConfigData = {
  title: "",
  show_new: true,
  show_pending: true,
  show_sold: true,
};
