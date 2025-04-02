import sliderImg from '@/static/slider.png'
import gridImg from '@/static/grid.png'
import galleryImg from '@/static/gallery.png'

export const styleConfigs = [
  {
    value: "grid",
    img: LoftyIdxUtils.static_url(gridImg),
    label: 'Grid'
  },
  {
    value: "slider",
    img: LoftyIdxUtils.static_url(sliderImg),
    label: 'Slider'
  },
  {
    value: "gallery",
    img: LoftyIdxUtils.static_url(galleryImg),
    label: 'Gallery'
  },
];

export const initConfigItems = ({
  gridConfig,
  sliderConfig,
  galleryConfig,
}) => {
  return [
    {
      type: "grid",
      items: [
        {
          key: "default",
          inputType: "number",
          label: "Maximum Number of Listings",
          value: gridConfig.default,
          min: 1,
          max: 6,
          step: 1,
        },
        {
          key: "showButton",
          inputType: "radio",
          label: "Show More Button",
          value: gridConfig.showButton,
          options: [
            { label: "Yes", value: true },
            { label: "No", value: false },
          ],
          onChange({ configItems, isShow, callback }) {
            if (callback && typeof callback == "function") {
              callback({
                configItems,
                isShow,
                effectKeys: ["buttonText"],
              });
            }
          },
        },
        {
          key: "buttonText",
          inputType: "text",
          label: "Button Text",
          show: gridConfig.showButton,
          value: gridConfig.buttonText,
          maxLength: 60
        },
      ],
    },
    {
      type: "slider",
      items: [
        {
          key: "layout",
          inputType: "radio",
          label: "Layout",
          value: sliderConfig.layout,
          options: [
            { label: "Full Width", value: "full" },
            { label: "Show next Listing", value: "next" },
            { label: "Show previous and next Listings", value: "prevNext" },
          ],
        },
        {
          key: "default",
          inputType: "number",
          label: "Maximum Number of Listings",
          value: sliderConfig.default,
          min: 1,
          max: 50,
          step: 1,
        },
        {
          key: "autoPlay",
          inputType: "radio",
          label: "Auto Play The Slider",
          value: sliderConfig.autoPlay,
          options: [
            { label: "Yes", value: true },
            { label: "No", value: false },
          ],
          onChange({ configItems, isShow, callback }) {
            if (callback && typeof callback == "function") {
              callback({
                configItems,
                isShow,
                effectKeys: ["duration", "speed"],
              });
            }
          },
        },
        {
          key: "duration",
          inputType: "number",
          label: "time in seconds between slides",
          show: sliderConfig.autoPlay,
          value: sliderConfig.duration,
          min: 1,
          max: 10,
          step: 1,
        },
        {
          key: "speed",
          inputType: "number",
          label: "slide speed(ms)",
          show: sliderConfig.autoPlay,
          value: sliderConfig.speed,
          min: 100,
          max: 1500,
          step: 100,
        },
        {
          key: "showButton",
          inputType: "radio",
          label: "Show More Button",
          value: sliderConfig.showButton,
          options: [
            { label: "Yes", value: true },
            { label: "No", value: false },
          ],
          onChange({ configItems, isShow, callback }) {
            if (callback && typeof callback == "function") {
              callback({
                configItems,
                isShow,
                effectKeys: ["buttonText"],
              });
            }
          },
        },
        {
          key: "buttonText",
          inputType: "text",
          label: "Button Text",
          show: sliderConfig.showButton,
          value: sliderConfig.buttonText,
          maxLength: 60
        },
      ],
    },
    {
      type: "gallery",
      items: [
        {
          key: "default",
          inputType: "number",
          label: "Maximum Number of Listings",
          value: galleryConfig.default,
          min: 1,
          max: 8,
          step: 1,
        },
        {
          key: "title",
          inputType: "text",
          label: "Title",
          value: galleryConfig.title,
          maxLength: 60
        },
        {
          key: "showButton",
          inputType: "radio",
          label: "Show More Button",
          value: galleryConfig.showButton,
          options: [
            { label: "Yes", value: true },
            { label: "No", value: false },
          ],
          onChange({ configItems, isShow, callback }) {
            if (callback && typeof callback == "function") {
              callback({
                configItems,
                isShow,
                effectKeys: ["buttonText"],
              });
            }
          },
        },
        {
          key: "buttonText",
          inputType: "text",
          label: "Button Text",
          show: galleryConfig.showButton,
          value: galleryConfig.buttonText,
          maxLength: 60
        },
      ],
    },
  ];
};
