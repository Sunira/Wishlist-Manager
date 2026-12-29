/**
 * Frontend scripts for Personal Wishlist Manager - Modern Design
 *
 * @package Personal_Wishlist_Manager
 */

(function($) {
	'use strict';

	$(function() {
		$('.personal-wishlist-container').each(function() {
			initWishlist($(this));
		});
	});

	function initWishlist($list) {

		/**
		 * Real-time filtering with debounce
		 */
		var filterTimeout;
		var pendingRequest;
		var mobileFilterQuery = window.matchMedia('(max-width: 768px)');
		var defaultSortValue = $list.data('sort') || 'date_desc';
		var priceInputSelector = '[data-control="pwm-min-price-filter"], [data-control="pwm-max-price-filter"]';

		function sanitizePriceString(value) {
			if (typeof value !== 'string') {
				return '';
			}

			var sanitized = value.replace(/[^0-9.]/g, '');
			var firstDotIndex = sanitized.indexOf('.');
			if (firstDotIndex !== -1) {
				sanitized = sanitized.slice(0, firstDotIndex + 1) + sanitized.slice(firstDotIndex + 1).replace(/\./g, '');
			}

			return sanitized;
		}

		function normalizePriceInputValue(value) {
			var sanitized = sanitizePriceString(value);
			if (!sanitized) {
				return '';
			}

			var numeric = parseFloat(sanitized);
			if (isNaN(numeric) || numeric < 0) {
				return '';
			}

			return (Math.round(numeric * 100) / 100).toString();
		}

		function debounce(func, wait) {
			return function() {
				var context = this;
				var args = arguments;
				clearTimeout(filterTimeout);
				filterTimeout = setTimeout(function() {
					func.apply(context, args);
				}, wait);
			};
		}

		function applyFilters() {
			var searchValue = $list.find('[data-control="pwm-search-filter"]').val();
			var categoryValue = $list.find('[data-control="pwm-category-filter"]').val();
			var minPrice = $list.find('[data-control="pwm-min-price-filter"]').val();
			var maxPrice = $list.find('[data-control="pwm-max-price-filter"]').val();
			var sortValue = $list.find('[data-control="pwm-sort-filter"]').val() || defaultSortValue;
			var columns = $list.data('columns') || 3;

			clearTimeout(filterTimeout);
			if (pendingRequest) {
				pendingRequest.abort();
			}

			// Show loading state
			$list.find('.personal-wishlist-grid').addClass('pwm-loading');

			// Make AJAX request
			pendingRequest = $.ajax({
				url: pwmFrontend.ajaxurl,
				type: 'POST',
				data: {
					action: 'pwm_filter_items',
					nonce: pwmFrontend.nonce,
					search: searchValue,
					category: categoryValue,
					min_price: minPrice || 0,
					max_price: maxPrice || 999999,
					sort: sortValue,
					columns: columns,
					scope: $list.attr('data-scope'),
					signature: $list.attr('data-signature')
				},
				success: function(response) {
					if (response.success) {
						// Update grid HTML
						$list.find('.personal-wishlist-grid').html(response.data.html);

						// Update count
						if (response.data.count === 0) {
							$list.find('.wishlist-results-count').text('No items found');
						} else if (response.data.count === 1) {
							$list.find('.wishlist-results-count').text('Showing 1 item');
						} else {
							$list.find('.wishlist-results-count').text('Showing ' + response.data.count + ' items');
						}

						// Highlight search terms if present
						if (response.data.search_term) {
							highlightSearchTerms(response.data.search_term);
						}

						// Update active filters display
						updateActiveFilters();

					}
				},
				complete: function() {
					// Remove loading state
					$list.find('.personal-wishlist-grid').removeClass('pwm-loading');
				},
				error: function(request, status) {
					if (status === 'abort') {
						return;
					}
					$list.find('.personal-wishlist-grid').removeClass('pwm-loading');
					alert('An error occurred while filtering items. Please try again.');
				}
			});
		}

		function highlightSearchTerms(searchTerm) {
			if (!searchTerm || searchTerm.trim() === '') {
				return;
			}

			var $grid = $list.find('.personal-wishlist-grid');
			var regex = new RegExp('(' + escapeRegex(searchTerm) + ')', 'gi');

			// Highlight in titles
			$grid.find('.wishlist-card-title').each(function() {
				var $this = $(this);
				var text = $this.text();
				var highlightedText = text.replace(regex, '<mark class="pwm-highlight">$1</mark>');
				$this.html(highlightedText);
			});

			// Highlight in categories
			$grid.find('.wishlist-card-category').each(function() {
				var $this = $(this);
				var text = $this.text();
				var highlightedText = text.replace(regex, '<mark class="pwm-highlight">$1</mark>');
				$this.html(highlightedText);
			});

			// Highlight in reasons
			$grid.find('.wishlist-card-reason').each(function() {
				var $this = $(this);
				var html = $this.html();
				// Only highlight text nodes, not HTML tags
				var tempDiv = $('<div>').html(html);
				highlightTextNodes(tempDiv[0], regex);
				$this.html(tempDiv.html());
			});
		}

		function highlightTextNodes(node, regex) {
			if (node.nodeType === 3) {
				// Text node
				var text = node.nodeValue;
				if (regex.test(text)) {
					var highlightedText = text.replace(regex, '<mark class="pwm-highlight">$1</mark>');
					var span = document.createElement('span');
					span.innerHTML = highlightedText;
					node.parentNode.replaceChild(span, node);
				}
			} else if (node.nodeType === 1 && node.nodeName !== 'SCRIPT' && node.nodeName !== 'STYLE') {
				// Element node
				for (var i = 0; i < node.childNodes.length; i++) {
					highlightTextNodes(node.childNodes[i], regex);
				}
			}
		}

		function escapeRegex(string) {
			return string.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
		}

		function updateActiveFilters() {
			var searchValue = $list.find('[data-control="pwm-search-filter"]').val();
			var categoryValue = $list.find('[data-control="pwm-category-filter"]').val();
			var minPrice = $list.find('[data-control="pwm-min-price-filter"]').val();
			var maxPrice = $list.find('[data-control="pwm-max-price-filter"]').val();
			var minPriceDefault = parseFloat($list.find('[data-control="pwm-min-price-filter"]').data('default-value'));
			var maxPriceDefault = parseFloat($list.find('[data-control="pwm-max-price-filter"]').data('default-value'));
			var sortValue = $list.find('[data-control="pwm-sort-filter"]').val();
			var activeFilterCount = 0;

			if (searchValue) {
				activeFilterCount += 1;
			}

			if (categoryValue) {
				activeFilterCount += 1;
			}

			var hasCustomMin = minPrice !== '' && !isNaN(parseFloat(minPrice)) && parseFloat(minPrice) !== minPriceDefault;
			var hasCustomMax = maxPrice !== '' && !isNaN(parseFloat(maxPrice)) && parseFloat(maxPrice) !== maxPriceDefault;

			if (hasCustomMin || hasCustomMax) {
				activeFilterCount += 1;
			}

			// Add sort filter if not default
			if (sortValue && sortValue !== defaultSortValue) {
				activeFilterCount += 1;
			}

			var $inlineReset = $list.find('[data-control="pwm-inline-reset-wrap"]');

			if (activeFilterCount > 0) {
				$inlineReset.show();
			} else {
				$inlineReset.hide();
			}

			updateMobileFilterCount(activeFilterCount);
		}

		function updateMobileFilterCount(count) {
			var $count = $list.find('[data-control="pwm-mobile-filter-count"]');
			if (!$count.length) {
				return;
			}

			if (count > 0) {
				$count.text(count).show();
			} else {
				$count.hide();
			}
		}

		function setMobileFiltersOpen(isOpen) {
			var $wrapper = $list.find('.wishlist-filters-wrapper');
			var $toggle = $list.find('[data-control="pwm-mobile-filter-toggle"]');

			$wrapper.toggleClass('pwm-mobile-open', isOpen);
			$toggle.attr('aria-expanded', isOpen ? 'true' : 'false');
		}

		function syncMobileFiltersState() {
			if (!$list.find('[data-control="pwm-mobile-filter-toggle"]').length) {
				return;
			}

			if (mobileFilterQuery.matches) {
				if (!$list.find('.wishlist-filters-wrapper').hasClass('pwm-mobile-open')) {
					setMobileFiltersOpen(false);
				}
			} else {
				setMobileFiltersOpen(true);
			}
		}

		syncMobileFiltersState();

		$list.on('click', '[data-control="pwm-mobile-filter-toggle"]', function() {
			setMobileFiltersOpen(!$list.find('.wishlist-filters-wrapper').hasClass('pwm-mobile-open'));
		});

		$list.on('click', '[data-control="pwm-mobile-filter-done"]', function() {
			setMobileFiltersOpen(false);
		});

		// Filter event listeners
		$list.find('[data-control="pwm-search-filter"]').on('input', debounce(applyFilters, 300));
		$list.find('[data-control="pwm-category-filter"]').on('change', applyFilters);
		$list.on('input', priceInputSelector, function() {
			var sanitized = sanitizePriceString($(this).val() || '');
			if ($(this).val() !== sanitized) {
				$(this).val(sanitized);
			}
		});

		$list.on('blur change', priceInputSelector, function() {
			$(this).val(normalizePriceInputValue($(this).val() || ''));
		});

		$list.find(priceInputSelector).on('input', debounce(applyFilters, 500));
		$list.find('[data-control="pwm-sort-filter"]').on('change', applyFilters);

		// Clear all filters
		$list.on('click', '.pwm-clear-filters-trigger', function() {
			$list.find('[data-control="pwm-search-filter"]').val('');
			$list.find('[data-control="pwm-category-filter"]').val('');
			$list.find('[data-control="pwm-min-price-filter"]').val('');
			$list.find('[data-control="pwm-max-price-filter"]').val('');
			$list.find('[data-control="pwm-sort-filter"]').val(defaultSortValue);
			applyFilters();
		});

		/**
		 * Delete confirmation for wishlist items
		 */
		$list.on('click', '.pwm-delete-item', function(e) {
			if (!confirm('Are you sure you want to delete this item?')) {
				e.preventDefault();
				return false;
			}
		});

		/**
		 * Keyboard navigation for cards
		 */
		$list.on('keydown', '.wishlist-card-button', function(e) {
			// Allow Space and Enter to activate
			if (e.which === 32 || e.which === 13) {
				e.preventDefault();
				window.open($(this).attr('href'), '_blank');
			}
		});


		/**
		 * Handle window resize for responsive behavior
		 */
		var resizeTimeout;
		$(window).on('resize', function() {
			clearTimeout(resizeTimeout);
			resizeTimeout = setTimeout(function() {
				syncMobileFiltersState();
			}, 250);
		});

		/**
		 * Initialize tooltips (if using a tooltip library)
		 */
		if (typeof $.fn.tooltip === 'function') {
			$list.find('[title]').tooltip({
				position: {
					my: 'center bottom-10',
					at: 'center top'
				}
			});
		}

		/**
		 * Add animation classes on scroll (optional enhancement)
		 */
		if ('IntersectionObserver' in window) {
			var fadeObserver = new IntersectionObserver(function(entries) {
				entries.forEach(function(entry) {
					if (entry.isIntersecting) {
						$(entry.target).addClass('fade-in');
						fadeObserver.unobserve(entry.target);
					}
				});
			}, {
				threshold: 0.1
			});

			$list.find('.wishlist-card').each(function() {
				fadeObserver.observe(this);
			});
		}

	}

})(jQuery);
