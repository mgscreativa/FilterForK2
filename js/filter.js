	
	function k2filter(id,params){
		
		var $ = filterjq;
		this.module_id = id;
		this.filterForK2Ajax = null;
		this.filter_item_events = null;
		this.blocked = false;
		
		//preserve rating event handler after the ajax calls.
		if (jQuery('#k2FilterContainer'+id+' .itemRatingForm a').length > 0) {
            this.filter_item_events = jQuery._data(jQuery('#k2FilterContainer'+id+' .itemRatingForm a')[0], "events");
        }
		
		//helper registry class to handle the params
		function registry(options){
						
			this.data = options;
			
						
						
			this.get = function(k,def){
						
			if(typeof this.data != "undefined" && typeof this.data[k] !="undefined" && this.data[k] !=null){
					return this.data[k];
			}else{
					if(typeof def !="undefined" && def !=null) return def;
						return "";
						
						
				}
			}
							
		}
		
		this.params = new registry(params);
		
		var $this  = this;
		
		this.filter_data = function(start){
			
			
			
			
			if(!this.params.get('ShowCounter',1) && this.params.get('resultsOnSeparatePage',0) == 1){
				return false;
			}
			
			if(this.filterForK2Ajax){
				this.filterForK2Ajax.abort();
			}
			
			if (!start){
				start = 0;
			}
			
		
		
		if(!this.blocked){
		
			this.blocked = true;
			
				if(this.params.get('resultsOnSeparatePage', 0) != 1){
					$("#k2FilterContainer"+this.module_id).block({
						message: null,
						overlayCSS: {
							background: '#fff',
							opacity: 0.6
						}
					});
				
				}
			}	
			
			this.filterForK2Ajax = $.ajax({
				type: "post",
				url: this.params.get('ajax_url') + start,
				data: $('#k2ModuleBox'+this.module_id+' .filteDataForSerialize').serialize(),
				dataType: 'json',
				success: function (data, text) {
					
					if ($this.params.get('resultsOnSeparatePage', 0) != 1  && (!$this.params.get('is_separatepage_with_ajax') || $this.params.get('is_current_module_results_page'))) { 


                    //The rating event is bind so we have to reattach it to the ajax loaded content
                    //the method can change in new versions of k2, so we clone it directly from the object


                    $("#k2FilterContainer"+$this.module_id)[0].innerHTML = data.items;
                    if ($this.filter_item_events) {
                        $.each($this.filter_item_events, function (event, handlers) {
                            $.each(handlers, function (j, handler) {
                                $("#k2FilterContainer"+$this.module_id+" .itemRatingForm a").bind(event, handler);
                            });
                        });
                    }
						$this.blocked = false;
						
						$("#k2FilterContainer"+$this.module_id).unblock();
					}

					if ($this.params.get('ShowCounter', 1) == 1) { 
						$("#k2ModuleBox"+$this.module_id+" #k2FilterPlaceHolder i").html(data.total);
					} 
				
				},
				
				error: function (request, status, error) {
					if ($this.params.get('resultsOnSeparatePage', 0) == 1) {
						return false;
					}
					
					if(status == 'abort') return false;
					
					$this.blocked = false;
					
					$("#k2FilterContainer"+$this.module_id).unblock();
				}
			});
			
			
			
		}
		
		
		//selects initialize
		$("#k2ModuleBox"+$this.module_id+" select[data-parent=1]").bind("change",function(event){
			
			
			if(!$this.blocked){
		
			$this.blocked = true;
			
				if($this.params.get('resultsOnSeparatePage', 0) != 1){
					$("#k2FilterContainer"+$this.module_id).block({
						message: null,
						overlayCSS: {
							background: '#fff',
							opacity: 0.6
						}
					});
				
				}
			}
			
			
			if($this.filterForK2Ajax){
				$this.filterForK2Ajax.abort();
			}
			
			var val = $.trim($(this).val());
			
			var parent = this;
			
			if(val !="" && val !="0"){
			
			var url = $this.params.get("chained_ajax_url")+$(this).data("child");
			var data = {};
			
			var id = $(this).attr("name");
            var value = ($(this).is("select") ? $(":selected", this) : $(this)).val();
            
			url+="&"+id+"="+value;
			
			var an = $(this).data("ancestor")
			
			while(an){
				var id = $("#k2ModuleBox"+$this.module_id+" select#field_"+an+"_"+$this.module_id).attr("name");
				
				var value = $("#k2ModuleBox"+$this.module_id+" select#field_"+an+"_"+$this.module_id+" :selected").val();
				
				url+="&"+id+"="+value;
				
				
				
				var an = $("#k2ModuleBox"+$this.module_id+" select#field_"+an+"_"+$this.module_id).data("ancestor");
				
				
			}
			
		
						
			$this.filterForK2Ajax = $.getJSON(url, data, function(json) {
					var child = $("#k2ModuleBox"+$this.module_id+" select#field_"+$(parent).data("child")+"_"+$this.module_id);	
					//populate the child field.
					build.call(child, json);
                        /* Force updating the children. */
                    
						$("option:first",child).attr("selected","selected");
					
					
										
					 if($(child).hasClass("chzn-select")){
						$(child).trigger('liszt:updated').trigger('chosen:updated');
					  }
					  
					  //if the child is also a parent and the grandparent is changed, we need to null the child hierarchy.
					  if(child.data("parent")){
						$("#k2ModuleBox"+$this.module_id+" select#field_"+$(child).data("child")+"_"+$this.module_id).trigger("clear:chain");
					  }
					  
					  $this.filter_data();
                    });
			}else{
				
				$("#k2ModuleBox"+$this.module_id+" select#field_"+$(parent).data("child")+"_"+$this.module_id).trigger("clear:chain");
				$this.filter_data();
			
			}				
							
			
		});
		
		
		//selects initialize
		$("#k2ModuleBox"+$this.module_id+" select").bind("clear:chain",function(event){
				
				if(event.type == "clear:chain"){
					
					$('option:gt(0)',this).remove().end();
					$(this).prop('disabled', 'disabled')
					
		
					if ($(this).hasClass('chzn-select')) {
						$(this).val('').trigger('liszt:updated').trigger('chosen:updated');
					} else {
						$("option:first",this).attr("selected","selected");
					}
					
					
					if($(this).data("parent")){
							   $("#k2ModuleBox"+$this.module_id+" select#field_"+$(this).data("child")+"_"+$this.module_id).trigger("clear:chain");
				
					}
					
				}
							
			
		});
		
		
		 /* Build the select from given data. */
            function build(json) {
				
				var self = this;
				
				
                /* If select already had something selected, preserve it. */
                var selected_key = $(":selected", self).val();

                /* Clear the select. */
                $("option", self).remove();

                var option_list = [];
                if ($.isArray(json)) {
                    if ($.isArray(json[0])) {
                        /* JSON is already an array of arrays. */
                        /* [["","--"],["series-1","1 series"],["series-3","3 series"]] */
                        option_list = json;
                    } else {
                        /* JSON is an array of objects. */
                        /* [{"":"--"},{"series-1":"1 series"},{"series-3":"3 series"}] */
                        option_list = $.map(json, function(value) {
                            return $.map(value, function(value, index) {
                                return [[index, value]];
                            });
                        });
                    }
                } else {
                    /* JSON is an JavaScript object. Rebuild it as an array. */
                    /* {"":"--","series-1":"1 series","series-3":"3 series"} */
                    for (var index in json) {
                        if (json.hasOwnProperty(index)) {
                            option_list.push([index, json[index]]);
                        }
                    }
                }

                /* Add new options from json. */
                for (var i=0; i!==option_list.length; i++) {
                    var key = option_list[i][0];
                    var value = option_list[i][1];

                    /* Set the selected option from JSON. */
                    if ("selected" === key) {
                        selected_key = value;
                        continue;
                    }
                    var option = $("<option />").val(key).append(value);
                    $(self).append(option);
                }

                /* Loop option again to set selected. IE needed this... */
                $(self).children().each(function() {
                    if ($(this).val() === selected_key + "") {
                        $(this).attr("selected", "selected");
                    }
                });

                /* If we have only the default value disable select. */
                if (1 === $("option", self).size() && $(self).val() === "") {
                    $(self).prop("disabled", true);
                } else {
                    $(self).prop("disabled", false);
                }
            }
		
		
		
		//selects initialize
		$("#k2ModuleBox"+$this.module_id+" select[data-parent!=1]").bind("change",function(event){
				
					
					$this.filter_data();
				
			
		});
		
		
		$("#k2ModuleBox"+$this.module_id+" input:checkbox").bind("click",function(){
			$this.filter_data();
		});
		$("#k2ModuleBox"+$this.module_id+" input:radio").bind("click",function(){
			$this.filter_data();
		});
		
		//reset the filters 
		$("#k2ModuleBox"+$this.module_id+" .reset_button").bind("click",function(event){
			 event.preventDefault();
			 $this.reset_filters();
		});
		
		
		//init chosen filters
		$("#k2ModuleBox"+$this.module_id+" .chzn-select").chosen({
            width: "95%",
            disable_search_threshold: 10,
            allow_single_deselect: true,
            no_results_text: this.params.get("chosen_no_results")
        });
		
		//init range slider filters
		
		$("#k2ModuleBox"+this.module_id+" .addRangeFilter").each(function (i) {
			
			var minv = parseFloat($(this).attr('data-min'));
            var maxv = parseFloat($(this).attr('data-max'));
            var stepv = parseFloat($(this).attr('data-step'));
            var format = parseInt($(this).attr('data-format'));
            var id = $(this).attr('data-field');
            var values = new Array();
            var def = new Array();
            def[0] = minv;
            def[1] = maxv;
            values = document.getElementById('rangeAmount' + id + '_'+$this.module_id+'Hidden').value.split('-');
            if (values.length == 2) {
                def[0] = parseFloat(values[0]);
                def[1] = parseFloat(values[1]);
            }
			
			$(this).prop('slide', null);
			
			
			$(this).slider({
				range: true,
                values: [def[0], def[1]],
                min: minv,
                max: maxv,
                step: stepv,
                slide: function (event, ui) {
                    if (format) {

                        $("#k2ModuleBox"+$this.module_id+" #rangeAmount" + id).html($this.params.get('prefix')+ ui.values[ 0 ].filterForK2FormatMoney($this.params.get('decimals'),$this.params.get('thousand_point'), $this.params.get('decimal_point')) + $this.params.get('suffix') + " - " + $this.params.get('prefix') + ui.values[ 1 ].filterForK2FormatMoney($this.params.get('decimals'), $this.params.get('thousand_point'), $this.params.get('decimal_point')) + $this.params.get('suffix'));
                    } else {
                        $("#k2ModuleBox"+$this.module_id+" #rangeAmount" + id).html(ui.values[ 0 ] + " - " + ui.values[ 1 ]);
                    }
                    $("#k2ModuleBox"+$this.module_id+" #rangeAmount" + id + "_"+$this.module_id+"Hidden").val(ui.values[ 0 ] + "-" + ui.values[ 1 ]);
                },
                start: function (event, ui) {
                    if ($this.filterForK2Ajax) {
                        $this.filterForK2Ajax.abort();
                    }
                },
                stop: function (event, ui) {
                    if (ui.values[ 0 ] == minv && ui.values[ 1 ] == maxv) {
                        $("#k2ModuleBox"+$this.module_id+" #rangeAmount" + id + "_"+$this.module_id+"Hidden").val('');
                    }
                    $this.filter_data();
                }
            });
		});
			
		//core text search initialize
		$("#k2ModuleBox"+$this.module_id+" .processTextSearch").typing({
           start: function (event, $elem) {
				if ($this.filterForK2Ajax) {
					$this.filterForK2Ajax.abort();
				}
			},
			
			stop: function (event, $elem) {
				$this.filter_data();
			},
				delay: 600
			});
			
			
			
			this.reset_filters = function(){
				
				//reset chosen fields and selects
				$("#k2ModuleBox"+$this.module_id+" select").each(function () {

					if($(this).hasClass('chainedField')){
				
						$('option:gt(0)',this).remove().end();
						$(this).prop('disabled', 'disabled')
					}
		
					if ($(this).hasClass('chzn-select')) {
						$(this).val('').trigger('liszt:updated').trigger('chosen:updated');
						$(this).chosen("destroy").chosen();
					} else {
						$("option:first",this).attr("selected","selected");
					}
				});
			
				//reset check boxes
				$("#k2ModuleBox"+$this.module_id+" input:checkbox").attr('checked', false);
				//reset radio buttons
				$("#k2ModuleBox"+$this.module_id+" input:radio").attr('checked', false);
				//reset sliders
				$("#k2ModuleBox"+$this.module_id+" .addRangeFilter").each(function () {

					var options = $(this).slider('option');
					$(this).slider('values', [options.min, options.max]);
					var id = $(this).attr('data-field');
					$("#k2ModuleBox"+$this.module_id+" #rangeAmount" + id + "_"+$this.module_id+"Hidden").val('');
				});
				
				//reset text filter
				$("#k2ModuleBox"+$this.module_id+" .processTextSearch").val('');
				//reset date filters
				$("#k2ModuleBox"+$this.module_id+" .dateFilter").val('');
				//do the filtering again depending on the used mode
				if ($this.params.get('resultsOnSeparatePage', 0) == 0 || ($this.params.get('is_separatepage_with_ajax') && $this.params.get('is_current_module_results_page'))){
					$this.filter_data(0);
				}else{
					$("#filterForK2Module"+$this.module_id+"Form").submit();
				}
				
			}
				
		
		
	}