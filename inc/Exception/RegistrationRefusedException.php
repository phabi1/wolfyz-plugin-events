<?php

namespace Wolf\Events\Exception;

/**
 * Registration not saved, with a message written for the visitor (French,
 * no technical detail): the only message the registration form shows.
 */
class RegistrationRefusedException extends \RuntimeException
{
    public const GENERIC = "L'inscription n'a pas pu être enregistrée. Veuillez réessayer.";
}
