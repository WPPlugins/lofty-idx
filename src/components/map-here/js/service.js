import axios from 'axios';
import http from '@/api';
import util from '@/util';
import Latlng from './latlng';

const service = {
    // Get map style 
    style: function (styleKey = 'default') {
        return axios.get('/static/map-style/' + styleKey + '.json');
    },
    // Get the latitude and longitude of the center point of the map and zoom
    getMapCenter: function (type) {
        return axios
            .get(
                '/api-site/search/centerPoint?listingType=' +
                (type || 'all-listing')
            )
            .then(res => {
                return new Promise((resolve, reject) => {
                    const data = res.data ? res.data : res;
                    if (data && data.geoPoint) {
                        resolve({
                            lat: Latlng.getLatitude(data.geoPoint),
                            lng: Latlng.getLongitude(data.geoPoint),
                            zoom: data.zoom
                        });
                    } else {
                        reject('Failed to get the center point.');
                    }
                });
            });
    },
    // transfer googlemap address query
    geocode: function (address) {
        return new Promise((resolve, reject) => {
            if (address) {
                const data = {
                    query: address
                }
                http.get(`/search/home-j/here-api/geoPoint`, {data}).then(res => {
                    if(res.data) {
                        resolve({center: res.data})
                    }
                })
            } else {
                reject('Unknown address.');
            }
        });
    },
    // reverse geoparsing 
    latlngToAddress({ lat, lng }) {
        return util.getMapPs().then(maps => {
            return new Promise((resolve, reject) => {
                const latlng = new maps.LatLng(lat, lng);
                const geocoder = new maps.Geocoder();
                geocoder.geocode(
                    { location: latlng, language: 'en' },
                    (results, status) => {
                        if (status === maps.GeocoderStatus.OK) {
                            if (results?.[0]) {
                                const address = results[0].formatted_address;
                                resolve(address);
                            } else {
                                reject('No results found');
                            }
                        } else {
                            reject('Geocoder failed due to: ' + status);
                        }
                    }
                );
            });
        });
    }
};

export default service;
