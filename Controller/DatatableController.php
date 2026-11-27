<?php
declare(strict_types=1);

/*
 * This file is part of the SgDatatablesBundle package.
 *
 * (c) stwe <https://github.com/stwe/DatatablesBundle>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Sg\DatatablesBundle\Controller;

use DateTime;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Component\PropertyAccess\PropertyAccessor;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

use function count;
use function explode;
use function is_string;
use function sprintf;
use function strtolower;

/**
 * Class DatatableController
 */
final class DatatableController extends AbstractController
{
    //-------------------------------------------------
    // Actions
    //-------------------------------------------------

    /**
     * Edit field.
     *
     * @Route("/datatables/edit/field", methods={"POST"}, name="sg_datatables_edit")
     *
     * @param Request                $request
     * @param EntityManagerInterface $entityManager
     *
     * @return Response
     * @throws Exception
     */
    public function editAction(Request $request, EntityManagerInterface $entityManager): Response
    {
        if ($request->isXmlHttpRequest()) {
            // x-editable sends some default parameters
            $primaryKey = $request->request->get('pk');                                                                                               // entity primary key
            $field      = $request->request->get(
                'name',
            );                                                                                                                                        // e.g. comments.createdBy.username
            $value      = $request->request->get('value');                                                                                            // the new value

            // additional params
            $entityClassName     = $request->request->get(
                'entityClassName',
            );                                                                                                                                        // e.g. AppBundle\Entity\Post
            $token               = $request->request->get('token');
            $originalTypeOfField = $request->request->get('originalTypeOfField');
            $path                = $request->request->get('path'); // for toMany - the current element

            // check token
            if (!$this->isCsrfTokenValid('sg-datatables-editable', $token)) {
                throw new AccessDeniedException('DatatableController::editAction(): The CSRF token is invalid.');
            }

            // get an object by its primary key
            $entity = $this->getEntityByPk($entityClassName, $primaryKey, $entityManager);

            // the application's own security voters decide whether this entity may be edited
            $this->denyAccessUnlessGranted('EDIT', $entity);

            $propertyPath = $path ?? $field;
            if (!is_string($propertyPath) || $propertyPath === '') {
                throw new AccessDeniedException('DatatableController::editAction(): No field given.');
            }
            $this->assertFieldIsEditable($entityClassName, $propertyPath, $entityManager);

            /** @var PropertyAccessor $accessor */
            $accessor = PropertyAccess::createPropertyAccessorBuilder()
                                      ->enableMagicCall()
                                      ->getPropertyAccessor();

            // normalize the new value
            $value = $this->normalizeValue($originalTypeOfField, $value);

            // set new value
            $accessor->setValue($entity, $propertyPath, $value);

            // save all
            $entityManager->persist($entity);
            $entityManager->flush();

            return new Response('Success', 200);
        }

        return new Response('Bad request', 400);
    }

    //-------------------------------------------------
    // Helper
    //-------------------------------------------------

    /**
     * Finds an object by its primary key / identifier.
     *
     * @param string $entityClassName
     * @param mixed  $primaryKey
     */
    private function getEntityByPk($entityClassName, $primaryKey, EntityManagerInterface $entityManager): object
    {
        $entity = $entityManager->getRepository($entityClassName)->find($primaryKey);
        if (!$entity) {
            throw $this->createNotFoundException('DatatableController::getEntityByPk(): The entity does not exist.');
        }

        return $entity;
    }

    /**
     * Rejects a property path that does not resolve entirely to Doctrine-mapped
     * fields/associations on $entityClassName, so the request cannot target
     * unmapped properties or magic-call-only setters.
     */
    private function assertFieldIsEditable(string $entityClassName, string $propertyPath, EntityManagerInterface $entityManager): void
    {
        $metadata = $entityManager->getClassMetadata($entityClassName);
        $segments = explode('.', $propertyPath);

        foreach ($segments as $index => $segment) {
            // strip the toMany '[index]' suffix produced by Helper::getPropertyPathObjectNotation(),
            // e.g. 'comments[3]' => 'comments', so the association name itself can be validated
            $segment = preg_replace('/\[\d+\]$/', '', $segment);

            if (!$metadata->hasField($segment) && !$metadata->hasAssociation($segment)) {
                throw new AccessDeniedException(sprintf('DatatableController::editAction(): "%s" is not an editable field.', $propertyPath));
            }

            if ($index < count($segments) - 1) {
                if (!$metadata->hasAssociation($segment)) {
                    throw new AccessDeniedException(sprintf('DatatableController::editAction(): "%s" is not an editable field.', $propertyPath));
                }

                $metadata = $entityManager->getClassMetadata($metadata->getAssociationTargetClass($segment));
            }
        }
    }

    /**
     * @return bool|DateTime|float|int|string|null
     *
     * @throws Exception
     */
    private function normalizeValue(string $originalTypeOfField, $value)
    {
        switch ($originalTypeOfField) {
            case Types::DATETIME_MUTABLE:
                $value = ($value === null || $value === '') ? null : new DateTime($value);
                break;
            case Types::BOOLEAN:
                $value = $this->strToBool($value);
                break;
            case Types::TEXT:
            case Types::STRING:
                break;
            case Types::SMALLINT:
            case Types::INTEGER:
                $value = (int)$value;
                break;
            case Types::BIGINT:
                $value = (string)$value;
                break;
            case Types::FLOAT:
            case Types::DECIMAL:
                $value = (float)$value;
                break;
            default:
                throw new Exception("DatatableController::prepareValue(): The field type $originalTypeOfField is not editable.");
        }

        return $value;
    }

    /**
     * @throws Exception
     */
    private function strToBool(string $str): ?bool
    {
        $str = mb_strtolower($str);

        if ($str === 'null') {
            return null;
        }

        if ($str === 'true' || $str === '1') {
            return true;
        }

        if ($str === 'false' || $str === '0') {
            return false;
        }

        throw new Exception('DatatableController::strToBool(): Cannot convert string to boolean, expected string "true" or "false".');
    }
}
