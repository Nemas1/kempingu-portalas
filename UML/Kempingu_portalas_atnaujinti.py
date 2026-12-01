# MSOSA / MagicDraw Jython 2.7. Vykdyti atidarius esama Kempingu portalo projekta.
from __future__ import unicode_literals
import os
import traceback
from java.awt import Rectangle, Point, Color, Font
from java.io import File
from java.util import ArrayList
from javax.swing import JOptionPane
from com.nomagic.magicdraw.core import Application
from com.nomagic.magicdraw.openapi.uml import SessionManager, ModelElementsManager, PresentationElementsManager
from com.nomagic.magicdraw.uml import DiagramTypeConstants
from com.nomagic.magicdraw.export.image import ImageExporter
from com.nomagic.magicdraw.properties import PropertyManager, PropertyID
from com.nomagic.uml2.ext.jmi.helpers import CoreHelper
from com.nomagic.uml2.ext.magicdraw.classes.mdkernel import VisibilityKindEnum
from com.nomagic.uml2.ext.magicdraw.interactions.mdbasicinteractions import MessageSortEnum
from com.nomagic.uml2.ext.magicdraw.interactions.mdfragments import InteractionOperatorKindEnum
from com.nomagic.magicdraw.uml.symbols.shapes import SplitView

def resolve_path_endpoints(relationship, left, right, points=None):
    """Respect MagicDraw's actual client/supplier order, including associations."""
    client = CoreHelper.getClientElement(relationship)
    supplier = CoreHelper.getSupplierElement(relationship)
    left_element = left.getElement()
    right_element = right.getElement()
    if client == left_element and supplier == right_element:
        return (left, right, points)
    if client == right_element and supplier == left_element:
        return (right, left, list(reversed(points)) if points else points)
    raise ValueError('Ry\u0161io galai neatitinka simboli\u0173: ' + str(relationship) + '; API client=' + str(client) + '; API supplier=' + str(supplier) + '; kair\u0117=' + str(left_element) + '; de\u0161in\u0117=' + str(right_element))


class Atnaujinimas(object):

    def __init__(self, project):
        self.project = project
        self.factory = project.getElementsFactory()
        self.mem = ModelElementsManager.getInstance()
        self.pem = PresentationElementsManager.getInstance()
        self.elements = {}
        self.relationships = {}
        self.diagrams = []

    def create(self, kind, owner, name=None):
        element = getattr(self.factory, 'create' + kind + 'Instance')()
        if name is not None:
            element.setName(name)
        self.mem.addElement(element, owner)
        return element

    def comment(self, owner, body):
        comment = self.factory.createCommentInstance()
        comment.setBody(body)
        owner.getOwnedComment().add(comment)

    def multiplicity(self, element, mult):
        bits = mult.split('..')
        lo = int(bits[0])
        hi = -1 if bits[-1] == '*' else int(bits[-1])
        lower = self.factory.createLiteralIntegerInstance()
        lower.setValue(lo)
        upper = self.factory.createLiteralUnlimitedNaturalInstance()
        upper.setValue(hi)
        element.setLowerValue(lower)
        element.setUpperValue(upper)

    def association(self, owner, left, right, name='', lm='1', rm='1'):
        link = self.create('Association', owner, name)
        ends = list(link.getMemberEnd())
        if not ends:
            for unused in range(2):
                end = self.factory.createPropertyInstance()
                link.getOwnedEnd().add(end)
                if end not in link.getMemberEnd():
                    link.getMemberEnd().add(end)
            ends = list(link.getMemberEnd())
        if len(ends) != 2:
            raise ValueError('Nauja asociacija turi tur\u0117ti du galus; rasta: ' + str(len(ends)))
        for (end, classifier, mult) in [(ends[0], right, rm), (ends[1], left, lm)]:
            end.setType(classifier)
            self.multiplicity(end, mult)
        if CoreHelper.getClientElement(link) != left or CoreHelper.getSupplierElement(link) != right:
            raise ValueError('Asociacijos tip\u0173 priskyrimas nepavyko: ' + str(name) + '; gal\u0173 tipai=' + str([end.getType() for end in ends]))
        return link

    def generalization(self, child, parent):
        gen = self.factory.createGeneralizationInstance()
        gen.setGeneral(parent)
        child.getGeneralization().add(gen)
        return gen

    def diagram(self, owner, type_constant, name):
        diagram = self.mem.createDiagram(type_constant, owner)
        diagram.setName(name)
        view = self.project.getDiagram(diagram)
        view.ensureLoaded()
        self.diagrams.append((name.split(' ')[0], view))
        return view

    def shape(self, element, parent, box):
        view = self.pem.createShapeElement(element, parent)
        self.pem.reshapeShapeElement(view, Rectangle(*[int(v) for v in box]))
        return view

    def text(self, parent, text, box):
        view = self.pem.createTextBox(parent)
        self.pem.setText(view, text)
        self.pem.reshapeShapeElement(view, Rectangle(*[int(v) for v in box]))
        return view

    def path(self, rel, left, right, points=None):
        (left, right, points) = resolve_path_endpoints(rel, left, right, points)
        view = self.pem.createPathElement(rel, left, right)
        if points:
            jpoints = ArrayList()
            for (x, y) in points:
                jpoints.add(Point(int(x), int(y)))
            self.pem.changePathBreakPoints(view, jpoints)
        return view

    def property_value(self, view, key, value):
        pid = getattr(PropertyID, key)
        prop = self.pem.getProperty(view, pid)
        if prop is None:
            return
        current = prop.getValue()
        if isinstance(value, bool) and (not isinstance(current, bool)):
            return
        if isinstance(value, Font) and current is not None and (not isinstance(current, Font)):
            return
        if isinstance(value, Color) and current is not None and (not isinstance(current, Color)):
            return
        cloned = prop.clone()
        cloned.setValue(value)
        manager = PropertyManager()
        manager.addProperty(cloned)
        self.pem.setPresentationElementProperties(view, manager)

    def decorate(self, view, color=None):
        self.property_value(view, 'FONT', Font('Arial', Font.PLAIN, 16))
        if color:
            self.property_value(view, 'USE_FILL_COLOR', True)
            self.property_value(view, 'FILL_COLOR', Color.decode(color))

    def usecase_path(self, relationship, left, right, points=None):
        (left, right, points) = resolve_path_endpoints(relationship, left, right, points)
        path = self.pem.createPathElement(relationship, left, right)
        a = left.getBounds()
        b = right.getBounds()
        if points:
            client = Point(a.x if points[0][0] < a.x else a.x + a.width, int(a.y + a.height / 2))
            supplier = Point(b.x if points[-1][0] < b.x else b.x + b.width, int(b.y + b.height / 2))
        else:
            to_right = b.x >= a.x
            client = Point(a.x + a.width if to_right else a.x, int(a.y + a.height / 2))
            supplier = Point(b.x if to_right else b.x + b.width, int(b.y + b.height / 2))
        bends = ArrayList()
        for (x, y) in points or []:
            bends.add(Point(int(x), int(y)))
        self.pem.changePathPoints(path, supplier, client, bends)
        self.property_value(path, 'SHOW_END_MULTIPLICITY', False)
        self.property_value(path, 'SHOW_MULTIPLICITY', False)
        for child in path.getPresentationElements():
            self.property_value(child, 'SHOW_END_MULTIPLICITY', False)
            self.property_value(child, 'SHOW_MULTIPLICITY', False)
        return path

    def sequence_lifelines(self, interaction, d):
        lifelines = {}
        for p in d['participants']:
            role = self.factory.createPropertyInstance()
            role.setName('')
            role.setType(self.elements[p['id']])
            interaction.getOwnedAttribute().add(role)
            life = self.factory.createLifelineInstance()
            life.setName(p['name'])
            life.setRepresents(role)
            interaction.getLifeline().add(life)
            lifelines[p['id']] = life
        return lifelines

    def sequence_frame(self, interaction, definition, lifelines, operands):
        cf = self.factory.createCombinedFragmentInstance()
        cf.setName(definition['id'])
        cf.setInteractionOperator(InteractionOperatorKindEnum.ALT)
        for pid in definition.get('covers') or list(lifelines):
            cf.getCovered().add(lifelines[pid])
        parent = operands[definition['parent']] if definition.get('parent') else interaction
        parent.getFragment().add(cf)
        existing = list(cf.getOperand())
        if len(existing) > len(definition['branches']):
            raise ValueError('Nenumatytas alternatyvos \u0161ak\u0173 skai\u010dius.')
        for (i, b) in enumerate(definition['branches']):
            operand = existing[i] if i < len(existing) else self.factory.createInteractionOperandInstance()
            if operand not in cf.getOperand():
                cf.getOperand().add(operand)
            operand.setName(b['id'])
            guard = self.factory.createInteractionConstraintInstance()
            specification = self.factory.createLiteralStringInstance()
            specification.setValue(b['guard'])
            guard.setSpecification(specification)
            operand.setGuard(guard)
            operands[b['id']] = operand
        return cf

    def sequence_message(self, interaction, definition):
        message = self.factory.createMessageInstance()
        message.setName(definition['text'])
        sort = {'call': MessageSortEnum.SYNCHCALL, 'reply': MessageSortEnum.REPLY, 'async': MessageSortEnum.ASYNCHCALL}[definition['sort']]
        message.setMessageSort(sort)
        interaction.getMessage().add(message)
        return message

    def sequence_occurrences(self, interaction, message, definition, lifelines, operands):
        parent = operands[definition['operand']] if definition.get('operand') else interaction
        for (sending, pid) in [(True, definition['a']), (False, definition['b'])]:
            event = message.getSendEvent() if sending else message.getReceiveEvent()
            if event is None:
                event = self.factory.createMessageOccurrenceSpecificationInstance()
                if sending:
                    message.setSendEvent(event)
                else:
                    message.setReceiveEvent(event)
            if lifelines[pid] not in event.getCovered():
                event.getCovered().add(lifelines[pid])
            if event not in parent.getFragment():
                parent.getFragment().add(event)

    def sequence_events(self, d):
        events = [(f['bounds'][1], 0, f) for f in d['frames']]
        events.extend(((m['y'], 1, m) for m in d['messages']))
        return sorted(events, key=lambda item: (item[0], item[1]))

    def draw_sequence(self, d, package):
        interaction = self.create('Interaction', package, d['title'])
        self.comment(interaction, '\n'.join(d['notes']))
        view = self.diagram(interaction, DiagramTypeConstants.UML_SEQUENCE_DIAGRAM, d['id'] + ' ' + d['title'])
        view.open()
        self.property_value(view, 'SHOW_MESSAGE_NUMBERS', True)
        lifelines = self.sequence_lifelines(interaction, d)
        symbols = {}
        for p in d['participants']:
            symbol = self.shape(lifelines[p['id']], view, [p['x'] - 105, 90, 210, d['size'][1] - 240])
            self.decorate(symbol, '#d2eadb')
            symbols[p['id']] = symbol
        operands = {}
        frames = {}
        messages = {}
        paths = {}
        previous = None
        previous_y = 140
        for (y, kind, definition) in self.sequence_events(d):
            if kind == 0:
                frames[definition['id']] = self.sequence_frame(interaction, definition, lifelines, operands)
            else:
                message = self.sequence_message(interaction, definition)
                path = self.pem.createSequenceMessage(message, message.getMessageSort(), symbols[definition['a']], symbols[definition['b']], False, 0, previous, max(35, int(y - previous_y)))
                self.sequence_occurrences(interaction, message, definition, lifelines, operands)
                messages[definition['id']] = message
                paths[definition['id']] = path
                previous = message
                previous_y = y
        self.layout_sequence(d, view, frames, operands, paths)
        for definition in d['messages']:
            self.sequence_occurrences(interaction, messages[definition['id']], definition, lifelines, operands)
        last = max((max(p.getClientPoint().y, p.getSupplierPoint().y) for p in paths.values())) + 170
        self.text(view, '\n'.join(d['notes']), [35, last + 35, d['size'][0] - 70, 160])
        return view

    def layout_sequence(self, d, view, frames, operands, paths):
        anchors = [(m['y'], min(paths[m['id']].getClientPoint().y, paths[m['id']].getSupplierPoint().y)) for m in d['messages']]

        def mapped(y):
            if y <= anchors[0][0]:
                return int(y + anchors[0][1] - anchors[0][0])
            for ((a, b), (c, e)) in zip(anchors, anchors[1:]):
                if a <= y <= c:
                    return int(b + (e - b) * (y - a) / float(c - a))
            return int(y + anchors[-1][1] - anchors[-1][0])
        last = max((max(p.getClientPoint().y, p.getSupplierPoint().y) for p in paths.values())) + 170
        for p in d['participants']:
            life = next((l for l in view.getDiagram().getOwner().getLifeline() if l.getName() == p['name']))
            symbol = view.findPresentationElement(life, None)
            box = symbol.getBounds()
            self.pem.reshapeShapeElement(symbol, Rectangle(box.x, box.y, box.width, int(last - box.y)))
        shapes = {}
        for definition in d['frames']:
            cf = frames[definition['id']]
            (x, y, w, h) = definition['bounds']
            shape = view.findPresentationElement(cf, None)
            if shape is None:
                shape = self.pem.createShapeElement(cf, view, False, Point(int(x), mapped(y)))
            self.pem.reshapeShapeElement(shape, Rectangle(int(x), mapped(y), int(w), mapped(y + h) - mapped(y)))
            self.decorate(shape)
            shapes[definition['id']] = shape
        for definition in d['frames']:
            compartment = shapes[definition['id']].getInteractionOperandsCompartmentView()
            compartment.layoutChildren()
            splits = [s for s in compartment.getPresentationElements() if isinstance(s, SplitView)]
            for (i, branch) in enumerate(definition['branches'][1:]):
                previous = operands[definition['branches'][i]['id']]
                following = operands[branch['id']]
                split = next((s for s in splits if s.getFirstShape().getElement() == previous and s.getSecondShape().getElement() == following))
                box = split.getBounds()
                self.pem.reshapeShapeElement(split, Rectangle(box.x, mapped(branch['top']), box.width, box.height))
        self.verify_sequence(d, view, operands, paths)

    def verify_sequence(self, d, view, operands, paths):
        for definition in d['messages']:
            if not definition.get('operand'):
                continue
            operand = operands[definition['operand']]
            frame = view.findPresentationElement(operand.getOwner(), None)
            symbol = next((s for s in frame.getInteractionOperandsCompartmentView().getViews() if s.getElement() == operand))
            box = symbol.getBounds()
            path = paths[definition['id']]
            top = min(path.getClientPoint().y, path.getSupplierPoint().y)
            bottom = max(path.getClientPoint().y, path.getSupplierPoint().y)
            if top < box.y + 25 or bottom > box.y + box.height - 5:
                raise ValueError('Prane\u0161imas nepateko \u012f tinkam\u0105 alt \u0161ak\u0105: ' + definition['text'] + '; ' + definition['operand'] + '; y=' + str((top, bottom)) + '; \u0161akos ribos=' + str(box))

    def named(self, owner, name):
        return next((e for e in owner.getOwnedElement()
                     if hasattr(e, 'getName') and e.getName() == name), None)

    def required(self, owner, name):
        item = self.named(owner, name)
        if item is None:
            raise RuntimeError('Projekte nerastas elementas: ' + name)
        return item

    def view(self, owner, prefix):
        for view in self.project.getDiagrams():
            diagram = view.getDiagram()
            if diagram.getOwner() == owner and diagram.getName().startswith(prefix):
                view.ensureLoaded()
                return view
        raise RuntimeError('Projekte nerasta diagrama: ' + prefix)

    def symbol(self, diagram, item):
        symbol = diagram.findPresentationElement(item, None)
        if symbol is None:
            raise RuntimeError('Diagramoje nerastas simbolis: ' + item.getName())
        return symbol

    def edge(self, owner, left, right):
        for element in owner.getOwnedElement():
            if hasattr(element, 'getMemberEnd'):
                a = CoreHelper.getClientElement(element)
                b = CoreHelper.getSupplierElement(element)
                if (a == left and b == right) or (a == right and b == left):
                    return element
        return None

    def remove(self, diagram, element):
        shape = diagram.findPresentationElement(element, None)
        if shape is not None:
            self.pem.deletePresentationElement(shape)
        self.mem.removeElement(element)

    def change_comment(self, element, body):
        notes = list(element.getOwnedComment())
        if notes:
            notes[0].setBody(body)
        else:
            self.comment(element, body)

    def update_usecases(self, package, view):
        system = self.required(package, 'Kemping\u0173 portalas')
        registered = self.required(package, 'Registruotas naudotojas')
        customer = self.required(package, 'Klientas')
        manager = self.required(package, 'Kempingo administratorius')
        portal_admin = self.required(package, 'Portalo administratorius')
        email = self.required(package, 'El. pa\u0161to serveris')
        reserve = self.named(package, 'Pateikti rezervacij\u0105 ir nurodyti maitinim\u0105')
        if reserve is None:
            reserve = self.required(package, 'Pateikti rezervacij\u0105')
        reserve.setName('Pateikti rezervacij\u0105 ir nurodyti maitinim\u0105')
        self.change_comment(reserve, 'Klientas pasirenka datas, paslaug\u0173 kiekius ir nurodo, ar pageidauja maitinimo. Rezervacija perduodama kempingo administratoriui.')

        notice = self.named(package, 'Si\u0173sti prane\u0161im\u0105 klientui')
        if notice is None:
            notice = self.required(package, 'Si\u0173sti patvirtinimo lai\u0161k\u0105')
        notice.setName('Si\u0173sti prane\u0161im\u0105 klientui')
        self.change_comment(notice, 'Po administratoriaus patvirtinimo i\u0161siun\u010diamas informacinis lai\u0161kas su rezervacijos per\u017ei\u016bros nuoroda.')

        approve = self.named(package, 'Patvirtinti rezervacij\u0105')
        if approve is None:
            approve = self.required(package, 'Patvirtinti rezervacij\u0105 pagal URL')
        approve.setName('Patvirtinti rezervacij\u0105')
        self.change_comment(approve, 'Kempingo administratorius patvirtina jam priskirto kempingo rezervacij\u0105.')
        self.change_comment(manager, 'Gali per\u017ei\u016br\u0117ti ir valdyti tik jam priskirtus kempingus, j\u0173 rezervacijas ir pokalbius.')

        dishes = self.named(package, 'Tvarkyti patiekalus ir kainas')
        if dishes is None:
            dishes = self.required(package, 'Pakartotinai si\u0173sti patvirtinimo lai\u0161k\u0105')
        dishes.setName('Tvarkyti patiekalus ir kainas')
        self.change_comment(dishes, 'Maisto tiek\u0117jas \u012fveda ir kei\u010dia savo patiekal\u0173 pavadinimus, kainas bei rodym\u0105 meniu.')

        for case in (approve, dishes):
            old = self.edge(package, customer, case)
            if old is not None:
                self.remove(view, old)
        for case in (reserve, dishes):
            for relation in list(case.getInclude()):
                if relation.getAddition() == notice:
                    self.remove(view, relation)

        supplier = self.named(package, 'Maisto tiek\u0117jas')
        dish_box = self.symbol(view, dishes).getBounds()
        notice_box = self.symbol(view, notice).getBounds()
        if supplier is None:
            supplier = self.create('Actor', package, 'Maisto tiek\u0117jas')
            supplier_shape = self.shape(supplier, view, [
                max(dish_box.x + dish_box.width + 100, notice_box.x + 25),
                dish_box.y - 25, 130, 95
            ])
            self.decorate(supplier_shape, '#fffed8')
        gen = next((g for g in supplier.getGeneralization() if g.getGeneral() == registered), None)
        if gen is None:
            gen = self.generalization(supplier, registered)
        if view.findPresentationElement(gen, None) is None:
            a = self.symbol(view, supplier).getBounds()
            b = self.symbol(view, registered).getBounds()
            elbow = a.x + a.width + 40
            self.usecase_path(gen, self.symbol(view, supplier), self.symbol(view, registered),
                              [(elbow, a.y + a.height // 2), (elbow, b.y - 95),
                               (b.x + b.width + 30, b.y - 95),
                               (b.x + b.width + 30, b.y + b.height // 2)])

        for actor, case in ((manager, approve), (supplier, dishes)):
            association = self.edge(package, actor, case)
            if association is None:
                association = self.association(package, actor, case)
            if view.findPresentationElement(association, None) is None:
                self.usecase_path(association, self.symbol(view, actor), self.symbol(view, case))

        use_case = self.required(package, 'Valdyti paskyras ir teises')
        self.change_comment(use_case, 'Portalo administratorius kuria paskyras, \u012fskaitant maisto tiek\u0117jus, kei\u010dia roles ir paskyr\u0173 b\u016bsenas.')
        registration = self.named(package, 'Registruoti maisto tiek\u0117j\u0105')
        if registration is None:
            registration = self.create('UseCase', package, 'Registruoti maisto tiek\u0117j\u0105')
            registration.getSubject().add(system)
            self.comment(registration, 'Portalo administratorius rankiniu b\u016bdu \u012fveda tiek\u0117jo paskyros duomenis ir parenka rol\u0119 Maisto tiek\u0117jas.')
            moderator_box = self.symbol(view, self.required(package, 'Moderuoti atsiliepimus')).getBounds()
            shape = self.shape(registration, view, [
                moderator_box.x, moderator_box.y + moderator_box.height + 36,
                moderator_box.width, moderator_box.height
            ])
            self.decorate(shape, '#fffed8')
        relation = self.edge(package, portal_admin, registration)
        if relation is None:
            relation = self.association(package, portal_admin, registration)
        if view.findPresentationElement(relation, None) is None:
            self.usecase_path(relation, self.symbol(view, portal_admin), self.symbol(view, registration))

        include = next((e for e in approve.getInclude() if e.getAddition() == notice), None)
        if include is None:
            include = self.factory.createIncludeInstance()
            include.setAddition(notice)
            approve.getInclude().add(include)
        if view.findPresentationElement(include, None) is None:
            self.usecase_path(include, self.symbol(view, approve), self.symbol(view, notice))

        self.elements.update({'client': customer, 'system': system, 'admin': manager, 'mail': email})

    def attribute(self, owner, name, data_type):
        value = next((a for a in owner.getOwnedAttribute() if a.getName() == name), None)
        if value is None:
            value = self.factory.createPropertyInstance()
            value.setName(name)
            value.setVisibility(VisibilityKindEnum.PRIVATE)
            value.setType(data_type)
            self.multiplicity(value, '1')
            owner.getOwnedAttribute().add(value)

    def update_database(self, package, view):
        types = self.required(package, 'Tipai ir b\u016bsenos')
        role = self.required(types, 'Naudotojo rol\u0117')
        if not any(e.getName() == 'maistoTiekejas' for e in role.getOwnedLiteral()):
            literal = self.factory.createEnumerationLiteralInstance()
            literal.setName('maistoTiekejas')
            role.getOwnedLiteral().add(literal)
        status = self.required(types, 'Rezervacijos b\u016bsena')
        for literal in status.getOwnedLiteral():
            if literal.getName() == 'laukiaPatvirtinimo':
                literal.setName('laukiaAdministratoriaus')
        reservation = self.required(package, 'Rezervacija')
        boolean = self.required(types, 'boolean')
        self.attribute(reservation, 'pageidaujaMaitinimo', boolean)
        for attribute in list(reservation.getOwnedAttribute()):
            if attribute.getName() == 'patvirtinimoTerminas':
                self.mem.removeElement(attribute)

        link = self.named(package, 'Patvirtinimo nuoroda')
        if link is not None:
            old = self.edge(package, reservation, link)
            if old is not None:
                self.remove(view, old)
            self.remove(view, link)

        user = self.required(package, 'Naudotojas')
        dish = self.named(package, 'Patiekalas')
        if dish is None:
            dish = self.create('Class', package, 'Patiekalas')
            self.attribute(dish, 'pavadinimas', self.required(types, 'String'))
            self.attribute(dish, 'kaina', self.required(types, 'double'))
            self.attribute(dish, 'aktyvus', boolean)
            self.comment(dish, 'Patiekalo kaina SQL saugoma DECIMAL tipu. Patiekal\u0105 tvarko jo tiek\u0117jas.')
            user_box = self.symbol(view, user).getBounds()
            review_box = self.symbol(view, self.required(package, 'Atsiliepimas')).getBounds()
            symbol = self.shape(dish, view, [
                user_box.x, review_box.y + review_box.height + 60, 225, 118
            ])
            self.decorate(symbol, '#ffdfa8')
            self.property_value(symbol, 'SUPPRESS_CLASS_OPERATIONS', True)
            self.property_value(symbol, 'SUPPRESS_CLASS_ATTRIBUTES', False)
            self.property_value(symbol, 'SHOW_ATTRIBUTES_TYPE', True)
            self.property_value(symbol, 'ATTRIBUTE_FONT', Font('Arial', Font.PLAIN, 16))
        relation = self.edge(package, user, dish)
        if relation is None:
            relation = self.association(package, user, dish, 'tvarko patiekalus', '1', '0..*')
        if view.findPresentationElement(relation, None) is None:
            self.path(relation, self.symbol(view, user), self.symbol(view, dish))

    def update_booking_sequence(self, package):
        title = 'Rezervacijos pateikimas ir administratoriaus patvirtinimas'
        previous = self.named(package, 'Rezervacijos pateikimas ir patvirtinimas el. pa\u0161tu')
        current = self.named(package, title)
        if current is not None:
            return self.view(current, 'SD01 ')
        steps = [
            ('client', 'system', 'Pateikti datas, kiekius ir maitinimo pasirinkim\u0105', 'call'),
            ('system', 'system', 'Patikrinti \u012fvest\u012f ir paslaug\u0173 prieinamum\u0105', 'call'),
            ('system', 'client', 'Parodyti administratoriaus patvirtinimo laukian\u010di\u0105 rezervacij\u0105', 'reply'),
            ('admin', 'system', 'Atverti savo kempingo rezervacij\u0105', 'call'),
            ('system', 'admin', 'Parodyti rezervacij\u0105 ir maitinimo pasirinkim\u0105', 'reply'),
            ('admin', 'system', 'Patvirtinti rezervacij\u0105', 'call'),
            ('system', 'system', 'Patikrinti teises ir atnaujinti b\u016bsen\u0105', 'call'),
            ('system', 'mail', 'I\u0161si\u0173sti informacin\u012f lai\u0161k\u0105 klientui', 'call'),
            ('system', 'admin', 'Parodyti patvirtinimo rezultat\u0105', 'reply')
        ]
        participants = [
            ('client', 'Klientas', 170), ('system', 'Kemping\u0173 portalas', 720),
            ('admin', 'Kempingo administratorius', 1230), ('mail', 'El. pa\u0161to serveris', 1690)
        ]
        model = {
            'id': 'SD01', 'title': title, 'size': [1890, 1300],
            'participants': [dict(id=key, name=name, x=x) for key, name, x in participants],
            'frames': [],
            'messages': [dict(id=str(i), a=a, b=b, text=label, sort=sort, y=220 + i * 105)
                         for i, (a, b, label, sort) in enumerate(steps)],
            'notes': [
                'Esant klaidai ar viet\u0173 tr\u016bkumui rezervacija nesukuriama ir rodoma prie\u017eastis.',
                'Jei lai\u0161ko i\u0161si\u0173sti nepavyksta, patvirtinimo b\u016bsena lieka i\u0161saugota.'
            ]
        }
        view = self.draw_sequence(model, package)
        if previous is not None:
            self.mem.removeElement(previous)
        return view


def main():
    project = Application.getInstance().getProject()
    if project is None:
        raise RuntimeError('Pirmiausia atidarykite esam\u0105 Kemping\u0173 portalo projekt\u0105 UML/Untitled1.mdzip.')
    builder = Atnaujinimas(project)
    root = builder.required(project.getPrimaryModel(), 'Kemping\u0173 portalas')
    usecase = builder.required(root, '1 Panaudojimo atvejai')
    database = builder.required(root, '2 Esybi\u0173 klas\u0117s')
    sequences = builder.required(root, '3 Sek\u0173 diagramos')
    uc_view = builder.view(usecase, 'UC01 ')
    db_view = builder.view(database, 'DB01 ')
    session = SessionManager.getInstance()
    if session.isSessionCreated(project):
        raise RuntimeError('U\u017ebaikite vykstant\u012f redagavim\u0105 ir paleiskite makroprogram\u0105 dar kart\u0105.')
    session.createSession(project, 'Atnaujinti kemping\u0173 portalo UML')
    try:
        builder.update_usecases(usecase, uc_view)
        builder.update_database(database, db_view)
        sd_view = builder.update_booking_sequence(sequences)
        session.closeSession(project)
    except:
        session.cancelSession(project)
        raise

    folder = project.getDirectory()
    if folder:
        target = os.path.join(folder, 'Kempingu_portalas_atnaujinimas')
        try:
            if not os.path.isdir(target):
                os.makedirs(target)
            for key, diagram in (('UC01', uc_view), ('DB01', db_view), ('SD01', sd_view)):
                ImageExporter.export(diagram, ImageExporter.PNG, File(target, key + '.png'))
            message = 'Eksportuoti UC01, DB01 ir SD01 paveikslai: ' + target
        except:
            Application.getInstance().getGUILog().log(traceback.format_exc())
            message = 'Paveiksl\u0173 eksportas nepavyko. Juos galima i\u0161saugoti i\u0161 diagram\u0173 rankiniu b\u016bdu.'
    else:
        message = 'I\u0161saugokite projekt\u0105 ir eksportuokite diagramas i\u0161 MSOSA.'
    uc_view.open()
    JOptionPane.showMessageDialog(None, 'Atnaujintos UC01, DB01 ir SD01 diagramos.\nI\u0161saugokite projekt\u0105 (Ctrl+S).\n\n' + message, 'Kemping\u0173 portalas', JOptionPane.INFORMATION_MESSAGE)


try:
    main()
except:
    Application.getInstance().getGUILog().log(traceback.format_exc())
    JOptionPane.showMessageDialog(None, 'UML atnaujinti nepavyko. Klaid\u0105 rasite MSOSA prane\u0161im\u0173 lange.', 'Kemping\u0173 portalas', JOptionPane.ERROR_MESSAGE)
    raise
