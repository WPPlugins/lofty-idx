export function useMap(mapObj, Maps, mapbox) {
    let resizeObserver = null
    const map = mapObj
    const maps = Maps
    const polygonList = []

    function setCenter(center) {
        console.log('setCenter')
        if(center.lng && center.lat) {
            map.setCenter(center);
        }
    }
    function fitBoundary(boundary) {
        if(boundary.length > 0) {
            console.log('fitBoundary')
            const linestring = new maps.H.geo.LineString();
            boundary.forEach((line) => {
                linestring.pushPoint({
                    lng: line[0],
                    lat: line[1]
                });
            })
            map.getViewModel().setLookAtData(
                {
                    bounds: linestring.getBoundingBox()
                }
            );
        }
    }

    function drawPolygon(geometry) {
        console.log('geometry', geometry)
        clearPolygon()
        const color = {
            strokeColor: getComputedStyle(document.documentElement).getPropertyValue('--lofty-map-polygon-borderColor') || 'rgb(25, 25, 25)',
            fillColor: getComputedStyle(document.documentElement).getPropertyValue('--lofty-map-polygon-bgColor') || 'rgba(25, 25, 25, 0.2)',
            lineWidth: 2
        };
        geometry.forEach(data => {
            const wktData = window.H.util.wkt.toGeometry(data);
            const polygon = new window.H.map.Polygon(wktData, {
                style: color
            });
            polygonList.push(polygon)
            map.addObject(polygon);
        })
    }

    function clearPolygon() {
        polygonList.forEach(polygon => {
            map.removeObject(polygon);
        })
        polygonList.length = 0
    }

    function resizeMap() {
        resizeObserver = new ResizeObserver(() => {
            map.getViewPort().resize();
        })
        resizeObserver.observe(mapbox)
        onBeforeUnmount(()=>{
            resizeObserver && resizeObserver.disconnect()
        })
    }

    return {
        resizeMap,
        fitBoundary,
        setCenter,
        drawPolygon,
    }
}