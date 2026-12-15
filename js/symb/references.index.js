$(document).ready(function() {

	$('#tabs').tabs({
		active: getTabFromHash(),
		beforeLoad: function(event, ui) {
			$(ui.panel).html("<p>Loading...</p>");
		}
	});

	$('#tabs form').on('submit', function() {
		var active = $('#tabs').tabs('option', 'active');
		var href = $('#tabs a').eq(active).attr('href');

		if(href){
			this.action = this.action.replace(/#.*$/, '') + href;
		}
	});

	function getTabFromHash() {
		var hash = window.location.hash;
		if (!hash) return 0;

		var index = $('#tabs a').map(function(i, el) {
			return $(el).attr('href');
		}).get().indexOf(hash);

		return index >= 0 ? index : 0;
	}

    $('#occurrenceSampleTable').DataTable({
        paging: true,
        searching: true,
        ordering: true,
        pageLength: 25,
        lengthMenu: [10, 25, 50, 100],
        stripeClasses: ['odd', 'even'],
		autoWidth: false,
		dom: 'frtip',
		className: 'compact'
	});

    $("#checklist_search").autocomplete({
        source: function(request, response){
            $.getJSON("rpc/resourcesuggest.php", {
                type: "checklist",
                term: request.term
            }, response);
        },
        minLength: 2,
        select: function(event, ui){
            $("#checklist_search").val(ui.item.label);
            $("#checklist_targetid").val(ui.item.value);

            $("#selectedChecklist").text("Selected: " + ui.item.label);

            return false;
        }
    });

	$("#dataset_search").autocomplete({
        source: function(request, response){
            $.getJSON("rpc/resourcesuggest.php", {
                type: "dataset",
                term: request.term
            }, response);
        },
        minLength: 2,
        select: function(event, ui){
            $("#dataset_search").val(ui.item.label);
            $("#dataset_targetid").val(ui.item.value);

            $("#selectedDataset").text("Selected: " + ui.item.label);

            return false;
        }
    });

	$("#collection_search").autocomplete({
        source: function(request, response){
            $.getJSON("rpc/resourcesuggest.php", {
                type: "collection",
                term: request.term
            }, response);
        },
        minLength: 2,
        select: function(event, ui){
            $("#collection_search").val(ui.item.label);
            $("#collection_targetid").val(ui.item.value);

            $("#selectedCollection").text("Selected: " + ui.item.label);

            return false;
        }
    });

});

function selectAll(source) {
	const checkboxes = document.querySelectorAll('input[name="scbox[]"]');
	checkboxes.forEach(cb => {
		cb.checked = source.checked;
	});
}

function fetchDOI(){
	const doi = document.getElementById("doiInput").value.trim();

	if(!doi){
		alert("Enter a DOI");
		return;
	}

	fetch("https://api.crossref.org/works/" + encodeURIComponent(doi))
		.then(res => res.json())
		.then(data => {
			if(!data.message){
				alert("Reference not found, ensure that you are using the full DOI and not a URL");
				return;
			}

			const d = data.message;

			if(d.title && d.title.length){
				let rawTitle = stripHTML(d.title[0]);
				rawTitle = cleanTitle(rawTitle);

				document.getElementById("title").value = rawTitle;
			}

			if(d.language){
				document.querySelector('[name="language"]').value = d.language;
			}

			if(d.author){
				let authors = d.author.map(a => {
					let given = a.given ? toTitleCase(a.given) : "";
					let family = a.family ? toTitleCase(a.family) : "";
					return (given ? given + " " : "") + family;
				});
				document.getElementById("creator").value = authors.join(", ");
			}

			if(d.issued && d.issued["date-parts"]){
				document.querySelector('[name="date"]').value =
					d.issued["date-parts"][0].join("-");
			}

			if(d["container-title"] && d["container-title"].length){
				document.querySelector('[name="source"]').value =  decodeHTML(d["container-title"][0])
			}

			if(d.license && d.license.length){
				let licenseObj = d.license.find(l => l["content-version"] === "vor") || d.license[0];

				if(licenseObj && licenseObj.URL){
					document.querySelector('[name="rights"]').value = licenseObj.URL;
				}
			}

			document.querySelector('[name="identifier"]').value = d.DOI || doi;

			document.querySelector('[name="url"]').value = d.DOI ? "https://doi.org/" + d.DOI.trim().toLowerCase() : "";

			if(d.type){
				document.querySelector('[name="type"]').value = d.type;
			}

			let citation = "";

			if(d.author && d.author.length){
				let authors = d.author.slice(0, 20).map(a => {
					let family = a.family ? toTitleCase(a.family) : "";

					let initials = "";
					if(a.given){
						initials = toTitleCase(a.given)
							.split(" ")
							.map(n => n.charAt(0).toUpperCase() + ".")
							.join(" ");
					}

					return family + ", " + initials;
				});
				if(d.author.length > 20){
					authors.push("...");
				}
				citation += authors.join(", ") + " ";
			}

			if(d.issued && d.issued["date-parts"]){
				let year = d.issued["date-parts"][0][0];
				if(year){
					citation += "(" + year + "). ";
				}
			}

			if(d.title && d.title.length){
				let rawTitle = stripHTML(d.title[0]);
				rawTitle = cleanTitle(rawTitle);
				citation += rawTitle + ". ";
			}

			if(d["container-title"] && d["container-title"].length){
				let journal = decodeHTML(d["container-title"][0]);
				citation += journal;
			}

			if(d.volume){
				citation += ", " + d.volume;
			}

			if(d.issue){
				citation += "(" + d.issue + ")";
			}

			if(d.page){
				citation += ": " + d.page;
			}

			if(d.volume || d.issue || d.page){
				citation += ". ";
			}

			if(d.DOI){
				citation += "https://doi.org/" + d.DOI;
			}

			document.getElementById("bibliographicCitation").value = citation;

		})
		.catch(err => {
			console.error(err);
			alert("Error fetching DOI data");
		});
}

function decodeHTML(str){
	const txt = document.createElement("textarea");
	txt.innerHTML = str;
	return txt.value;
}

function stripHTML(str){
    if(!str || typeof str !== "string") return "";

    try {
        const div = document.createElement("div");
        div.innerHTML = str;
        let text = div.textContent || div.innerText || "";

        if(text) return text.trim();
    } catch(e){
        console.warn("DOM parse failed, falling back:", str);
    }

    return str.replace(/<[^>]*>/g, "").trim();
}

function toTitleCase(str){
    return str.toLowerCase().replace(/\b\w/g, c => c.toUpperCase());
}

function cleanTitle(raw){
	return raw
		.replace(/[\r\n]+/g, ' ')
		.replace(/\s+/g, ' ')
		.trim();
}

