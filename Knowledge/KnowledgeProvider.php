<?php

namespace Modules\Wiki\Knowledge;

/**
 * Contract every knowledge-base provider must implement.
 * Core code talks only through this interface.
 */
interface KnowledgeProvider
{
    /**
     * Stable id used in team settings (e.g. "outline").
     *
     * @return string
     */
    public function id();

    /**
     * Human label for the admin UI.
     *
     * @return string
     */
    public function label();

    /**
     * Whether this provider can create a customer-facing share link.
     *
     * @return bool
     */
    public function supportsCustomerLink();

    /**
     * List groups for the admin picker. Uses the instance admin key.
     *
     * @param string $baseUrl
     * @param string $adminApiKey
     * @return array<int, array{id:string,name:string}>
     */
    public function listGroups($baseUrl, $adminApiKey);

    /**
     * Fulltext search with a team service-account key.
     *
     * @param string $baseUrl
     * @param string $teamApiKey
     * @param string $query
     * @return array{hits: array<int, array{id:string,title:string,collection:?string,snippet:string,url:string}>, error:?string}
     */
    public function search($baseUrl, $teamApiKey, $query);

    /**
     * Read a document body with a team key.
     *
     * @param string $baseUrl
     * @param string $teamApiKey
     * @param string $documentId
     * @return array{id:string,title:string,text:string,url:string}|array{error:string}
     */
    public function read($baseUrl, $teamApiKey, $documentId);

    /**
     * Collections and documents the team key may edit.
     *
     * @param string $baseUrl
     * @param string $teamApiKey
     * @return array{nodes: array<int, array{id:string,parent_id:?string,title:string,type:string}>, error:?string}
     */
    public function writableTree($baseUrl, $teamApiKey);

    /**
     * Create an unpublished draft.
     *
     * @param string $baseUrl
     * @param string $teamApiKey
     * @param array{title:string,text:string,collection_id:?string,parent_document_id:?string} $draft
     * @return array{id:string,title:string,url:string}|array{error:string}
     */
    public function createDraft($baseUrl, $teamApiKey, array $draft);

    /**
     * Optional customer share. Providers that cannot share return an error.
     *
     * @param string $baseUrl
     * @param string $teamApiKey
     * @param string $documentId
     * @param array{days:int} $options
     * @return array{url:string,expires_at:?string,created:bool}|array{error:string}
     */
    public function customerLink($baseUrl, $teamApiKey, $documentId, array $options);
}
