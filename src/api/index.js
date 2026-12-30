import axios from "axios";
import { getLoftyVersion } from "@/const";

import {  getQueryParams } from '@/util';
function acceptRequest(headers,data) {
  let obj = getQueryParams();
  if (obj.mlsOrgId && obj.complianceCheck) {
      data.mlsOrgId = obj.mlsOrgId;
      data.complianceCheck = obj.complianceCheck;
  }
  if(data.mlsOrgId && data.complianceCheck){
    headers['including-inactive-mls'] = true;
  }
 
}

export default {
  get(url, options = {}) {
    const action = options.action || "lofty_idx";
    options.data = options.data || {};
    let data = {
      action: action,
      path: url,
      // _ajax_nonce: LoftyIdxUtils.ajax_nonce || Date.now(),
      ...options.data,
    };
    let header = options.headers || {};
    header["Lofty-Version"] = getLoftyVersion();
    header["Content-Type"] = "application/x-www-form-urlencoded;charset=UTF-8";
    acceptRequest(header,data);
    return new Promise(function (resolve, reject) {
      axios({
        method: "GET",
        // don't hardcode admin ajax endpoint
        url: LoftyIdxUtils.ajax_url,
        data: data,
        params: data,
        headers: header,
        cancelToken: options.cancelToken
      })
        .then((response) => {
          if (typeof response === "string") {
            response = JSON.parse(response);
          }
          resolve(response.data);
        })
        .catch((error) => {
          reject(error);
        });
    });
  },
  post(url, options) {
    const action = options.action || "lofty_idx";
    let header = {
      "Content-Type": "application/json",
      "Lofty-Version": getLoftyVersion(),
      ...(options.headers || {}),
    };
    const data = {
      ...(options.data || {}),
    };
    // The proxy checks this nonce on admin writes (VRP-1381). It goes in the query string:
    // the body is JSON, which check_ajax_referer() does not read.
    const nonce = LoftyIdxUtils.ajax_nonce
      ? `&_ajax_nonce=${encodeURIComponent(LoftyIdxUtils.ajax_nonce)}`
      : '';
    acceptRequest(header,data);
    return new Promise(function (resolve, reject) {
      axios({
        method: "POST",
        url: `${
          LoftyIdxUtils.ajax_url
        }?action=${action}&path=${encodeURIComponent(url)}${nonce}`,
        data,
        headers: header,
        cancelToken: options.cancelToken,
      })
        .then((response) => {
          if (typeof response === "string") {
            response = JSON.parse(response);
          }
          resolve(response.data);
        })
        .catch((error) => {
          reject(error);
        });
    });
  },
};
