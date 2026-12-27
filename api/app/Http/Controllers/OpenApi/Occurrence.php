<?php

namespace App\Http\Controllers\OpenApi;

use OpenApi\Annotations as OA;

/**
 * @OA\Components(
 *
 *     @OA\Parameter(
 *         parameter="collid",
 *         name="collid",
 *         in="query",
 *         description="Collection identifier (primary key)",
 *         required=false,
 *         @OA\Schema(type="integer")
 *     ),
 *
 *     @OA\Parameter(
 *         parameter="catalogNumber",
 *         name="catalogNumber",
 *         in="query",
 *         description="Catalog number",
 *         required=false,
 *         @OA\Schema(type="string")
 *     ),
 *
 *     @OA\Parameter(
 *         parameter="occurrenceID",
 *         name="occurrenceID",
 *         in="query",
 *         description="Occurrence global unique identifier (GUID)",
 *         required=false,
 *         @OA\Schema(type="string")
 *     ),
 *
 *     @OA\Parameter(
 *         parameter="additionalIdentifier",
 *         name="additionalIdentifier",
 *         in="query",
 *         description="Additional identifier assigned to occurrence, previousy referenced as dwc:otherCatalogNumbers",
 *         required=false,
 *         @OA\Schema(type="string")
 *     ),
 *
 *     @OA\Parameter(
 *         parameter="family",
 *         name="family",
 *         in="query",
 *         description="family",
 *         required=false,
 *         @OA\Schema(type="string")
 *     ),
 *
 *     @OA\Parameter(
 *         parameter="scientificName",
 *         name="scientificName",
 *         in="query",
 *         description="Scientific name, without authorship",
 *         required=false,
 *         @OA\Schema(type="string")
 *     ),
 *
 *     @OA\Parameter(
 *         parameter="tid",
 *         name="tid",
 *         in="query",
 *         description="Taxon identifier (primary key) of scientific name",
 *         required=false,
 *         @OA\Schema(type="integer")
 *     ),
 *
 *     @OA\Parameter(
 *         parameter="includeChildTaxa",
 *         name="includeChildTaxa",
 *         in="query",
 *         description="Setting to true will include occurrences identified to child taxa (accepted values: true/false or 1/0)",
 *         required=false,
 *         @OA\Schema(type="boolean",default=false)
 *     ),
 *
 *     @OA\Parameter(
 *         parameter="recordedBy",
 *         name="recordedBy",
 *         in="query",
 *         description="Collector/observer of occurrence",
 *         required=false,
 *         @OA\Schema(type="string")
 *     ),
 *
 *     @OA\Parameter(
 *         parameter="recordedByLastName",
 *         name="recordedByLastName",
 *         in="query",
 *         description="Last name of collector/observer of occurrence",
 *         required=false,
 *         @OA\Schema(type="string")
 *     ),
 *
 *     @OA\Parameter(
 *         parameter="recordNumber",
 *         name="recordNumber",
 *         in="query",
 *         description="Personal number of the collector or observer of the occurrence",
 *         required=false,
 *         @OA\Schema(type="string")
 *     ),
 *
 *     @OA\Parameter(
 *         parameter="eventDateMin",
 *         name="eventDateMin",
 *         in="query",
 *         description="Date (YYYY-MM-DD) when occurrence was collected or observed, or earliest date if eventDateMax is supplied to produce a range",
 *         required=false,
 *         @OA\Schema(type="string")
 *     ),
 *
 *     @OA\Parameter(
 *         parameter="eventDateMax",
 *         name="eventDateMax",
 *         in="query",
 *         description="Last date (YYYY-MM-DD) range that the occurrence was collected or observed.",
 *         required=false,
 *         @OA\Schema(type="string")
 *     ),
 *
 *     @OA\Parameter(
 *         parameter="country",
 *         name="country",
 *         in="query",
 *         description="country",
 *         required=false,
 *         @OA\Schema(type="string")
 *     ),
 *
 *     @OA\Parameter(
 *         parameter="stateProvince",
 *         name="stateProvince",
 *         in="query",
 *         description="State / Province, or second level political unit",
 *         required=false,
 *         @OA\Schema(type="string")
 *     ),
 *
 *     @OA\Parameter(
 *         parameter="county",
 *         name="county",
 *         in="query",
 *         description="County / parish, or third level political unit",
 *         required=false,
 *         @OA\Schema(type="string")
 *     ),
 *
 *     @OA\Parameter(
 *         parameter="decimalLatitudeMin",
 *         name="decimalLatitudeMin",
 *         in="query",
 *         description="Minimum latitude as a decimal (e.g lower limit of bounding box)",
 *         required=false,
 *         @OA\Schema(type="number")
 *     ),
 *
 *     @OA\Parameter(
 *         parameter="decimalLatitudeMax",
 *         name="decimalLatitudeMax",
 *         in="query",
 *         description="Maximum latitude as a decimal (e.g upper limit of bounding box)",
 *         required=false,
 *         @OA\Schema(type="number")
 *     ),
 *
 *     @OA\Parameter(
 *         parameter="decimalLongitudeMin",
 *         name="decimalLongitudeMin",
 *         in="query",
 *         description="Minimum longitude as a decimal (e.g lower limit of bounding box)",
 *         required=false,
 *         @OA\Schema(type="number")
 *     ),
 *
 *     @OA\Parameter(
 *         parameter="decimalLongitudeMax",
 *         name="decimalLongitudeMax",
 *         in="query",
 *         description="Maximum longitude as a decimal (e.g upper limit of bounding box)",
 *         required=false,
 *         @OA\Schema(type="number")
 *     ),
 *
 *     @OA\Parameter(
 *         parameter="elevationMin",
 *         name="elevationMin",
 *         in="query",
 *         description="Minimum elevation in meters to nearest integer",
 *         required=false,
 *         @OA\Schema(type="integer")
 *     ),
 *
 *     @OA\Parameter(
 *         parameter="elevationMax",
 *         name="elevationMax",
 *         in="query",
 *         description="Maximum elevation in meters to nearest integer",
 *         required=false,
 *         @OA\Schema(type="integer")
 *     ),
 *
 *     @OA\Parameter(
 *         parameter="depthMin",
 *         name="depthMin",
 *         in="query",
 *         description="Minimum depth in meters to nearest integer",
 *         required=false,
 *         @OA\Schema(type="integer")
 *     ),
 *
 *     @OA\Parameter(
 *         parameter="depthMax",
 *         name="depthMax",
 *         in="query",
 *         description="Maximum depth in meters to nearest integer",
 *         required=false,
 *         @OA\Schema(type="integer")
 *     ),
 *
 *     @OA\Parameter(
 *         parameter="datasetID",
 *         name="datasetID",
 *         in="query",
 *         description="Dataset identifier associated with groups of occurrences. See [https://docs.symbiota.org/User_Guide/Datasets/](https://docs.symbiota.org/User_Guide/Datasets/)",
 *         required=false,
 *         @OA\Schema(type="string")
 *     ),
 *
 *     @OA\Parameter(
 *         parameter="dateLastModifiedMin",
 *         name="dateLastModifiedMin",
 *         in="query",
 *         description="Single date that the occurrence was last modified, or minimum date when dateLastModifiedMax supplied to obtain a range (YYYY-MM-DD)",
 *         required=false,
 *         @OA\Schema(type="string")
 *     ),
 *
 *     @OA\Parameter(
 *         parameter="dateLastModifiedMax",
 *         name="dateLastModifiedMax",
 *         in="query",
 *         description="Maximum date range that the occurrence was last modified (YYYY-MM-DD) ",
 *         required=false,
 *         @OA\Schema(type="string")
 *     ),
 *
 *     @OA\Parameter(
 *         parameter="returnStatistics",
 *         name="returnStatistics",
 *         in="query",
 *         description="If set to true, outputs only specimen and media counts across all collection IDs (aka collid). (accepted values: true/false or 1/0)",
 *         required=false,
 *         @OA\Schema(type="boolean",default=false)
 *     ),
 *
 *     @OA\Parameter(
 *         parameter="limit",
 *         name="limit",
 *         in="query",
 *         description="Controls the number of results per page",
 *         required=false,
 *         @OA\Schema(type="integer", default=100)
 *     ),
 *
 *     @OA\Parameter(
 *         parameter="offset",
 *         name="offset",
 *         in="query",
 *         description="Determines the starting point for the search results. A limit of 100 and offset of 200, will display 100 records starting the 200th record.",
 *         required=false,
 *         @OA\Schema(type="integer", default=0)
 *     )
 *
 * )
 */
class OpenApiDefinitions {
}

?>