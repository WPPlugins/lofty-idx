<template>
    <div class="radius-search" v-show="showRadiusOption">
        <div class="radius-search-title">Radius</div>
        <div class="position-wrapper">
            <div class="select-container">
                <Select
                    :dataList="mileList"
                    :value="radiusValue"
                    @change="changeRadius"
                    @closeSuggestion="closeSuggestion"
                    ref="select"
                /><span class="select-tag">near</span>
            </div>
            <div class="key-search">
                <i class="lofty_iconfont icon-search"></i>
                <input
                    type="text"
                    v-model="location"
                    @mousedown.stop
                    @dblclick.stop
                    @focus.stop="handleMutual"
                    @touchstart.stop="handleMutual"
                    @input.stop="searchSuggest"
                    placeholder="Input a location to center the map"
                    ref="input"
                    :class="{'show-clear-content':location}"
                />
                <i class="lofty_iconfont icon-close" v-if="location" @click="clearLocation"></i>
            </div>
            <div class="arrow-style"></div>
            <ul v-show="suggestList.length>0 && showSuggest" class="autocomplete">
              <li v-for="address in suggestList" :key="address" class="item" @click="changeLocation(address)">
                <i class="lofty_iconfont icon-location_02"></i>
                <span v-html="address"></span>
              </li>
            </ul>
            <span
                class="lofty_iconfont icon-close"
                id="close_radius_search_form"
                @click.stop="$emit('onClose')"
            ></span>
        </div>
    </div>
</template>
<script>
import Select from './_components/Select.vue';
import service from '../../js/service';
import util from "@/util"
import http from '@/api'
let BACKUP_ADDRESS = '';
export default {
    name: 'radius-search',
    inject: ['isMobile'],
    data() {
        return {
            location: BACKUP_ADDRESS,
            suggestList: [],
            radius: null,
            latlng: null,
            mileList: [1, 1.5, 2, 2.5, 3, 3.5, 4, 4.5, 5, 10, 15, 20, 25, 30, 50].map(value => ({value, label: value + (value > 1 ? ' miles':' mile')})),
            showSuggest: false
        };
    },
    computed: {
        radiusValue: {
            get({ radius }) {
                if (radius) {
                    if (typeof radius === 'object') {
                        return radius;
                    } else {
                        return {
                            value: radius,
                            label: `${radius} ${ radius>1 ? 'miles': 'mile'}`
                        };
                    }
                } else {
                    return { value: 1, label: '1 mile' };
                }
            },
            set(val) {
                this.radius = val;
            }
        },
    },
    props: {
        compCountry: {
            type: String,
            default: 'usa'
        },
        map: {
          type: Object
        },
        showRadiusOption:{
            type: Boolean,
        },
        clearKey: {
          type: Number,
          default: 1
        }
    },
    components: {
        Select
    },
    watch: {
      clearKey() {
        BACKUP_ADDRESS = ''
      }
    },
    methods: {
        async initComplete() {
          this.location = BACKUP_ADDRESS
        },
        searchSuggest: util.debounce(async function (e){
          const data = {
            query: e.target.value,
            country: 'usa',
            beginHighlight: encodeURIComponent('<mark>'),
            endHighlight: encodeURIComponent('</mark>'),
            maxresults: 20
          }
          const res = await http.get('/search/home-j/here-api/autoSuggest', { data })
          const suggestList = res.data.filter(item => !!item.address.street)
          const result = []
          for (let i = 0, k = 0, len = suggestList.length; k < 5 && i < len ; i++) {
            let address = this.formatAddress(suggestList[i])
            if(address && result.indexOf(address) === -1) {
              result.push(address)
              k++
            }
          }
          this.suggestList = result
          this.showSuggest = true
        }),
        async changeLocation(address) {
          BACKUP_ADDRESS = address.replace(/<mark>|<\/mark>/g, '');
          this.location = BACKUP_ADDRESS
          let res = await service.geocode(address.replace(/<mark>|<\/mark>/g, ''), true);
          this.latlng = res.center;
          this.$emit('submit', {
            location: this.latlng,
            radius: this.radiusValue.value
          });
          this.showSuggest = false;
        },
        changeRadius(item) {
            this.radius = item;
            if (this.latlng) {
                this.$emit('submit', {
                    location: this.latlng,
                    radius: item.value
                });
            }
        },
        clearLocation() {
           BACKUP_ADDRESS = ''
           this.location = '';
           this.showSuggest = false
        },
        handleMutual() {
            this.$refs.select.showList = false;
            this.showSuggest = true;
        },
        stopResizeEvent(e) {
            if (e && e.preeventDefault) {
                e.preeventDefault();
            } else {
                window.event.returnValue = false;
            }
            return false;
        },
        closeSuggestion() {
            this.showSuggest = false
        },
        formatAddress(item) {
          let address = item.address,
              detailAddr = this.getAddressItem(address, ['houseNumber', 'street']) + this.getAddressItem(address, ['city']);
          return detailAddr
              ? decodeURIComponent(
                  detailAddr +
                  this.getAddressItem(address, ['state', 'postalCode'], false)
              )
              : null;
        },
        getAddressItem(address, names, comma) {
          let addr = [],
              lastItem;
          for (let i = 0, len = names.length; i < len; i++) {
            let item = address[names[i]];
            if (item && lastItem !== item) {
              addr.push((lastItem = item));
            }
          }
          return addr.length ? addr.join(' ') + (comma === false ? '' : ', ') : '';
        }
    },
    mounted() {
        this.isMobileSize &&
            window.addEventListener('resize', this.stopResizeEvent, false);
    },
    beforeUnmount() {
        this.isMobile && window.removeEventListener('resize', this.stopResizeEvent);
    }
};
</script>
<style lang="scss">
.radius-search {
    width: 320px;
    cursor: auto;
    background: #ffffff;
    box-shadow: 0 4px 8px rgba(0, 10, 30, 0.2);
    border-radius: 4px;
    z-index: 500;
    transform: translate(-50%, -100%);
    position: relative;
    .radius-search-title {
      color: #191919;
      font-size: 16px;
      font-family: 'font-bold';
      padding: 10px 0 0 15px;
    }
    .position-wrapper {
        padding: 8px 15px 20px 15px;
        .select-container {
            display: flex;
            align-items: center;
            .select-wrapper {
                flex: 1;
                select {
                    width: 100%;
                    height: 100%;
                }
            }
            .select-tag {
                margin-left: 10px;
                font-size: 14px;
                color: #a0a3af;
            }
        }
        .key-search {
            margin-top: 10px;
            background: #ffffff;
            height: 36px;
            display: flex;
            align-items: center;
            position: relative;
            .lofty_iconfont {
                color: #c6c8d1;
                display: block;
                position: absolute;
                &.icon-search{
                    padding-left: 10px;
                    font-size: 14px;
                }
                &.icon-close{
                    font-size: 12px;
                    right: 11px;
                    top: 7px;
                }
            }
            input {
                padding-left: 30px;
                height: 100%;
                width: 100%;
                color: #515666;
                font-size: 15px;
                line-height: 16px;
                border: solid 1px #ddd;
                outline: none;
                &.show-clear-content{
                    padding-right: 34px;
                }
                &:hover {
                  border-color: #111;
                }
            }
        }
        .arrow-style {
            position: absolute;
            width: 10px;
            height: 10px;
            transform: rotate(-45deg) translate(-50%);
            background: #ffffff;
            left: 50%;
            top: calc(100% - 8px);
        }
        .lofty_iconfont.icon-close {
            position: absolute;
            font-size: 14px;
            color: #a0a3af;
            right: 16px;
            top: 11px;
            cursor: pointer;
        }
        .autocomplete {
          position: absolute;
          background: #fff;
          padding: 0;
          list-style: none;
          z-index: 3000;
          width: 90%;
          .item {
            cursor: default;
            padding: 0 4px;
            text-overflow: ellipsis;
            overflow: hidden;
            white-space: nowrap;
            line-height: 30px;
            text-align: left;
            border-top: 1px solid #e6e6e6;
            font-size: 11px;
            color: #999;
            .icon-location_02 {
              font-size: 12px;
              margin-right: 4px;
            }
            mark {
              font-size: 13px;
              font-weight: bold;
              color: #000;
              background: none;
            }
            &.selected {
              background-color: #fafafa;
            }
            &:hover {
              background-color: #fafafa;
            }
          }
      }
    }
}
</style>
