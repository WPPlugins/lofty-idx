import util from '@/util';
import ImPopper from '../popper/index.vue';
/**
 *  The page turning component provides two update methods ：
 * 1.  provided  updateUrl  hour ， Send the request yourself ， pass the data through  refresh  Event update to parent component ， and update your own data
 * 2.  No  updateUrl  hour ， pass  pageChange  The event sends the page flip data to the parent component ， After the parent component updates the data, pass  props  Update the data of the page turning component
 */
function incrementArray(start, len) {
    return [...Array(len)].map((_, idx) => idx + start);
}
export default {
    emits: ['refresh', 'pageChange'],
    components: { ImPopper },
    props: {
        totalPage: {
            type: Number,
            default: 0
        },
        pageSize: {
            type: Number,
            default: 24
        },
        pageNum: {
            type: Number,
            default: 1
        },
        updateUrl: {
            type: String
        },
        theme: {
            type: String,
            default: ''
        },
        noScroll: {
            type: Boolean,
            default: false
        }
    },
    data: function() {
        return {
            curNum: this.pageNum,
            size: this.pageSize,
            total: this.totalPage
        };
    },
    watch: {
        pageNum() {
            if (this.pageNum <= 0 || this.pageNum > this.totalPage) {
                this.curNum = 1;
            } else {
                this.curNum = this.pageNum;
            }
        },
        pageSize() {
            this.size = this.pageSize;
        },
        totalPage() {
            this.total = this.totalPage;
        }
    },
    computed: {
        isMobileSize() {
            return util.isMobile
        },
        gapStyle({ isMobileSize }) {
            if (!isMobileSize) {
                return;
            }
            let screenWidth = document.body.clientWidth,
                boxCount = this.numsToShow.length + 2,
                boxWidth = 30;
            let gap = screenWidth / boxCount - boxWidth;
            if (!gap || gap < 0) {
                gap = 3;
            }
            if (gap > 15) {
                gap = 15;
            }
            return { '--calc-gap': Math.floor(gap) + 'px' };
        },
        numsToShow({ isMobileSize }) {
            let showAllNum = 6;
            if (this.total <= showAllNum) {
                //when <=6，show all
                return incrementArray(1, this.total);
            }
            //some page num must in ellipsis
            let num = isMobileSize ? 3 : 5; // How many are shown in the middle
            let half = Math.floor(num / 2);
            let slice1 = this.curNum - half - 1;
            if (slice1 <= 1) {
                slice1 = 0; //middle nums align left
            }
            let slice2 = slice1 + num;
            if (slice2 >= this.total - 1) {
                slice2 = this.total; // middle nums align right
                slice1 = this.total - num;
            }
            let ret = incrementArray(slice1 + 1, slice2 - slice1);
            // [...Array(slice2-slice1)].map((_,idx)=>1+slice1+idx)
            if (slice1 > 0) {
                //add som num to left
                if (slice2 == this.total && num == 3) {
                    ret.unshift(1, 2, incrementArray(3, slice1 - 2));
                } else {
                    ret.unshift(1, incrementArray(2, slice1 - 1));
                }
            }
            if (slice2 < this.total) {
                //add some num to right
                if (slice1 == 0 && num == 3) {
                    ret.push(
                        incrementArray(slice2 + 1, this.total - slice2 - 2),
                        this.total - 1,
                        this.total
                    );
                } else {
                    ret.push(
                        incrementArray(slice2 + 1, this.total - slice2 - 1),
                        this.total
                    );
                }
            }
            return ret;
        },
        prevDisabled() {
            return this.curNum === 1;
        },
        nextDisabled() {
            return this.curNum === this.total;
        }
    },
    created() {
        if (this.curNum <= 0 || this.curNum > this.total) {
            this.curNum = 1;
        }
    },
    methods: {
        getPageLink(num) {
            const { origin, pathname, search } = window.location
            const u = new URL(`${pathname}${search}`, origin);
            u.searchParams.set('currPage', num);
            return u.toString().replace(origin, '');
        },
        selectPage(num, e) {
            if (Array.isArray(num)) {
                return;
            }
            this.pageChange(num);
        },
        pageChange(num) {
            this.curNum = num;
            if (this.updateUrl) {
                if (!this.request) {
                    this.request = util.throttledRequest();
                }
                this.request({
                    url: this.updateUrl,
                    params: {
                        pageSize: this.size,
                        page: num
                    }
                }).then(data => {
                    if (data && data.totalPage) {
                        this.total = data.totalPage;
                    }
                    this.$emit('refresh', data);
                });
            } else {
                this.$emit('pageChange', {
                    pageSize: this.size,
                    page: num
                });
            }
        },
        goPrev() {
            !this.prevDisabled && this.pageChange(this.curNum - 1);
        },
        goNext() {
            !this.nextDisabled && this.pageChange(this.curNum + 1);
        },
        goFirst() {
            this.pageChange(1);
        },
        goLast() {
            this.pageChange(this.total);
        }
    }
};
